<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\Session;

use Generated\Shared\Transfer\CustomerCriteriaTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use Spryker\Zed\Customer\Business\CustomerFacadeInterface;
use SprykerEco\Shared\PunchoutGateway\Logger\PunchoutLoggerInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Business\Channel\ConnectionChannelValidatorInterface;
use SprykerEco\Zed\PunchoutGateway\Persistence\PunchoutGatewayEntityManagerInterface;
use SprykerEco\Zed\PunchoutGateway\Persistence\PunchoutGatewayRepositoryInterface;

class PunchoutSessionTokenConsumer implements PunchoutSessionTokenConsumerInterface
{
    protected const string LOG_MESSAGE_SESSION_TOKEN_EXPIRED = 'The PunchOut session token was expired for the token exchange.';

    public function __construct(
        protected PunchoutGatewayEntityManagerInterface $entityManager,
        protected PunchoutGatewayRepositoryInterface $repository,
        protected ConnectionChannelValidatorInterface $connectionChannelValidator,
        protected CustomerFacadeInterface $customerFacade,
        protected PunchoutLoggerInterface $punchoutLogger,
    ) {
    }

    public function consumeSessionToken(
        PunchoutSessionStartRequestTransfer $punchoutSessionStartRequestTransfer,
    ): PunchoutSessionStartResponseTransfer {
        $sessionToken = $punchoutSessionStartRequestTransfer->getSessionTokenOrFail();
        $affectedRows = $this->entityManager->updatePunchoutSessionTokenAsExpired($sessionToken);
        $logContext = [
            PunchoutGatewayConfig::LOG_CONTEXT_TOKEN_PREFIX => mb_substr($sessionToken, 0, PunchoutGatewayConfig::SESSION_TOKEN_LOG_PREFIX_LENGTH),
            PunchoutGatewayConfig::LOG_CONTEXT_AFFECTED_ROWS => $affectedRows,
        ];

        if ($affectedRows === 0) {
            return $this->createErrorResponse(PunchoutGatewayConfig::ERROR_SESSION_NOT_FOUND, $logContext);
        }

        $this->punchoutLogger->logGenericInfoMessage(static::LOG_MESSAGE_SESSION_TOKEN_EXPIRED, $logContext);

        $punchoutSessionTransfer = $this->repository->findPunchoutSessionByToken($sessionToken);

        if ($punchoutSessionTransfer === null) {
            return $this->createErrorResponse(PunchoutGatewayConfig::ERROR_SESSION_NOT_FOUND, $logContext);
        }

        $connectionTransfer = $punchoutSessionTransfer->getConnectionOrFail();
        $channelErrorMessage = $this->connectionChannelValidator->validateConnectionChannel($connectionTransfer, true);

        if ($channelErrorMessage !== null) {
            return $this->createErrorResponse($channelErrorMessage, $logContext);
        }

        if ($punchoutSessionTransfer->getIdCustomer() === null) {
            return $this->createErrorResponse(PunchoutGatewayConfig::ERROR_SESSION_CUSTOMER_ID_IS_NULL, $logContext);
        }

        $customerResponseTransfer = $this->customerFacade->getCustomerByCriteria(
            (new CustomerCriteriaTransfer())->setIdCustomer($punchoutSessionTransfer->getIdCustomer()),
        );

        if (!$customerResponseTransfer->getIsSuccess() || !$customerResponseTransfer->getHasCustomer()) {
            return $this->createErrorResponse(PunchoutGatewayConfig::ERROR_CUSTOMER_NOT_RESOLVED, $logContext);
        }

        return (new PunchoutSessionStartResponseTransfer())
            ->setIsSuccess(true)
            ->setCustomer($customerResponseTransfer->getCustomerTransferOrFail())
            ->setStoreName($connectionTransfer->getStoreName())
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
