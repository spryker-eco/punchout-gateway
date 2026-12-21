<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\Session;

use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use Spryker\Zed\Quote\Business\QuoteFacadeInterface;
use SprykerEco\Shared\PunchoutGateway\Logger\PunchoutLoggerInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Business\Channel\ConnectionChannelValidatorInterface;
use SprykerEco\Zed\PunchoutGateway\Persistence\PunchoutGatewayRepositoryInterface;

class PunchoutSessionReader implements PunchoutSessionReaderInterface
{
    public function __construct(
        protected QuoteFacadeInterface $quoteFacade,
        protected ConnectionChannelValidatorInterface $connectionChannelValidator,
        protected PunchoutLoggerInterface $punchoutLogger,
        protected PunchoutGatewayRepositoryInterface $repository,
    ) {
    }

    public function getPunchoutSessionByToken(
        PunchoutSessionStartRequestTransfer $punchoutSessionStartRequestTransfer,
    ): PunchoutSessionStartResponseTransfer {
        $sessionToken = $punchoutSessionStartRequestTransfer->getSessionTokenOrFail();
        $logContext = [
            PunchoutGatewayConfig::LOG_CONTEXT_TOKEN_PREFIX => mb_substr($sessionToken, 0, PunchoutGatewayConfig::SESSION_TOKEN_LOG_PREFIX_LENGTH),
        ];

        $punchoutSessionTransfer = $this->repository->findValidPunchoutSessionByToken($sessionToken);

        if ($punchoutSessionTransfer === null) {
            return $this->createErrorResponse(PunchoutGatewayConfig::ERROR_SESSION_NOT_FOUND, $logContext);
        }

        $connectionTransfer = $punchoutSessionTransfer->getConnectionOrFail();
        $channelErrorMessage = $this->connectionChannelValidator->validateConnectionChannel($connectionTransfer, true);

        if ($channelErrorMessage !== null) {
            return $this->createErrorResponse($channelErrorMessage, $logContext);
        }

        $quoteResponseTransfer = $this->quoteFacade->findQuoteById($punchoutSessionTransfer->getIdQuoteOrFail());

        if (!$quoteResponseTransfer->getIsSuccessful()) {
            return $this->createErrorResponse(PunchoutGatewayConfig::ERROR_QUOTE_NOT_FOUND_FOR_SESSION, $logContext);
        }

        return (new PunchoutSessionStartResponseTransfer())
            ->setIsSuccess(true)
            ->setStoreName($connectionTransfer->getStoreName())
            ->setQuote($quoteResponseTransfer->getQuoteTransfer())
            ->setPunchoutSession($punchoutSessionTransfer);
    }

    /**
     * @param array<string, mixed> $logContext
     */
    protected function createErrorResponse(string $logMessage, array $logContext): PunchoutSessionStartResponseTransfer
    {
        $this->punchoutLogger->logGenericErrorMessage($logMessage, $logContext);

        return (new PunchoutSessionStartResponseTransfer())
            ->setIsSuccess(false)
            ->setErrorMessage(PunchoutGatewayConfig::ERROR_SESSION_NOT_FOUND);
    }
}
