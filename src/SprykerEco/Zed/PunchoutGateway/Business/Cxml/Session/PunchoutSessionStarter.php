<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\Cxml\Session;

use Generated\Shared\Transfer\CustomerCriteriaTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use Spryker\Zed\Customer\Business\CustomerFacadeInterface;
use Spryker\Zed\Quote\Business\QuoteFacadeInterface;
use SprykerEco\Shared\PunchoutGateway\Logger\PunchoutLoggerInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Business\Channel\ConnectionChannelValidatorInterface;
use SprykerEco\Zed\PunchoutGateway\Persistence\PunchoutGatewayRepositoryInterface;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig;

class PunchoutSessionStarter implements PunchoutSessionStarterInterface
{
    protected const string ERROR_SESSION_INVALID = 'PunchOut session is invalid or expired';

    protected const string ERROR_CUSTOMER_NOT_FOUND = 'Customer of the cXML session was not found.';

    protected const string ERROR_SESSION_PROTOCOL_MISMATCH = 'The PunchOut session is not a cXML session.';

    public function __construct(
        protected CustomerFacadeInterface $customerFacade,
        protected QuoteFacadeInterface $quoteFacade,
        protected PunchoutLoggerInterface $punchoutLogger,
        protected ConnectionChannelValidatorInterface $connectionChannelValidator,
        protected PunchoutGatewayRepositoryInterface $repository,
        protected PunchoutGatewayConfig $config,
    ) {
    }

    public function startSession(
        PunchoutSessionStartRequestTransfer $sessionStartRequestTransfer,
    ): PunchoutSessionStartResponseTransfer {
        $this->punchoutLogger->logGenericInfoMessage('Starting cXML session processing...');

        $punchoutSessionTransfer = $this->repository->findValidPunchoutSessionByToken(
            $sessionStartRequestTransfer->getSessionTokenOrFail(),
        );

        if ($punchoutSessionTransfer === null) {
            $this->punchoutLogger->logGenericErrorMessage(
                SharedPunchoutGatewayConfig::ERROR_SESSION_NOT_FOUND,
                [
                    'tokenPrefix' => mb_substr(
                        $sessionStartRequestTransfer->getSessionTokenOrFail(),
                        0,
                        SharedPunchoutGatewayConfig::SESSION_TOKEN_LOG_PREFIX_LENGTH,
                    ),
                ],
            );

            return $this->createErrorResponse(static::ERROR_SESSION_INVALID);
        }

        $connectionTransfer = $punchoutSessionTransfer->getConnectionOrFail();
        $channelErrorMessage = $this->connectionChannelValidator->validateConnectionChannel($connectionTransfer, false);

        if ($channelErrorMessage !== null) {
            $this->punchoutLogger->logGenericErrorMessage($channelErrorMessage);

            return $this->createErrorResponse(static::ERROR_SESSION_INVALID);
        }

        if ($connectionTransfer->getProtocolType() !== SharedPunchoutGatewayConfig::PROTOCOL_TYPE_CXML) {
            $this->punchoutLogger->logGenericErrorMessage(static::ERROR_SESSION_PROTOCOL_MISMATCH);

            return $this->createErrorResponse(static::ERROR_SESSION_INVALID);
        }

        if (!$punchoutSessionTransfer->getIdQuote()) {
            $this->punchoutLogger->logGenericInfoMessage(
                'Quote was not created for this cXML session.',
            );
        }

        $customerCriteriaTransfer = (new CustomerCriteriaTransfer())
            ->setIdCustomer($punchoutSessionTransfer->getIdCustomer())
            ->setWithExpanders(true);

        $customerResponseTransfer = $this->customerFacade->getCustomerByCriteria($customerCriteriaTransfer);

        if (!$customerResponseTransfer->getIsSuccess() || !$customerResponseTransfer->getHasCustomer()) {
            $this->punchoutLogger->logGenericErrorMessage(
                SharedPunchoutGatewayConfig::ERROR_CUSTOMER_NOT_RESOLVED,
            );

            return $this->createErrorResponse(static::ERROR_CUSTOMER_NOT_FOUND);
        }

        $customerTransfer = $customerResponseTransfer->getCustomerTransferOrFail();
        $storeName = $connectionTransfer->getStoreNameOrFail();

        $responseTransfer = new PunchoutSessionStartResponseTransfer();
        $responseTransfer->setIsSuccess(true);
        $responseTransfer->setCustomer($customerTransfer);
        $responseTransfer->setStoreName($storeName);

        if ($punchoutSessionTransfer->getIdQuote()) {
            $quoteResponseTransfer = $this->quoteFacade->findQuoteById($punchoutSessionTransfer->getIdQuote());

            if (!$quoteResponseTransfer->getIsSuccessful()) {
                $this->punchoutLogger->logGenericErrorMessage(
                    SharedPunchoutGatewayConfig::ERROR_QUOTE_NOT_FOUND_FOR_SESSION,
                );

                return (new PunchoutSessionStartResponseTransfer())
                    ->setIsSuccess(false);
            }

            $quoteTransfer = $quoteResponseTransfer->getQuoteTransfer();
            $quoteTransfer->setCustomer($customerTransfer);
            $responseTransfer->setQuote($quoteTransfer);
        }

        $this->punchoutLogger->logGenericInfoMessage('cXML session processing is completed.');

        return $responseTransfer;
    }

    protected function createErrorResponse(string $errorMessage): PunchoutSessionStartResponseTransfer
    {
        $responseTransfer = new PunchoutSessionStartResponseTransfer();
        $responseTransfer->setIsSuccess(false);
        $responseTransfer->setErrorMessage($errorMessage);

        return $responseTransfer;
    }
}
