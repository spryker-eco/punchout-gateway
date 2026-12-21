<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\Oauth;

use DateInterval;
use DateTimeImmutable;
use Generated\Shared\Transfer\OauthUserTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Zed\OauthCustomerConnector\Business\OauthCustomerConnectorFacadeInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Business\Session\PunchoutSessionTokenConsumerInterface;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig;

class PunchoutSessionOauthUserProvider implements PunchoutSessionOauthUserProviderInterface
{
    public function __construct(
        protected PunchoutSessionTokenConsumerInterface $punchoutSessionTokenConsumer,
        protected OauthCustomerConnectorFacadeInterface $oauthCustomerConnectorFacade,
        protected UtilEncodingServiceInterface $utilEncodingService,
        protected PunchoutGatewayConfig $config,
    ) {
    }

    public function getOauthUser(OauthUserTransfer $oauthUserTransfer): OauthUserTransfer
    {
        $oauthUserTransfer->setIsSuccess(false);

        if (!$oauthUserTransfer->getPunchoutSessionToken()) {
            return $oauthUserTransfer;
        }

        $punchoutSessionStartResponseTransfer = $this->punchoutSessionTokenConsumer->consumeSessionToken(
            (new PunchoutSessionStartRequestTransfer())->setSessionToken($oauthUserTransfer->getPunchoutSessionToken()),
        );

        if (!$punchoutSessionStartResponseTransfer->getIsSuccess()) {
            return $oauthUserTransfer;
        }

        $oauthUserTransfer->setCustomerReference($punchoutSessionStartResponseTransfer->getCustomerOrFail()->getCustomerReference());
        $oauthUserTransfer = $this->oauthCustomerConnectorFacade->getCustomerImpersonationOauthUser($oauthUserTransfer);

        if (!$oauthUserTransfer->getIsSuccess()) {
            return $oauthUserTransfer;
        }

        return $this->addPunchoutMarker(
            $oauthUserTransfer,
            $punchoutSessionStartResponseTransfer->getPunchoutSessionOrFail()->getIdPunchoutSessionOrFail(),
        );
    }

    protected function addPunchoutMarker(OauthUserTransfer $oauthUserTransfer, int $idPunchoutSession): OauthUserTransfer
    {
        $userIdentifier = (array)$this->utilEncodingService->decodeJson((string)$oauthUserTransfer->getUserIdentifier(), true);
        $userIdentifier[SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_ID_PUNCHOUT_SESSION] = $idPunchoutSession;
        $userIdentifier[SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT] = (new DateTimeImmutable())
            ->add(new DateInterval($this->config->getStorefrontApiCustomerTokenTtl()))
            ->format(DATE_ATOM);

        return $oauthUserTransfer->setUserIdentifier($this->utilEncodingService->encodeJson($userIdentifier));
    }
}
