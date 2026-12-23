<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway\Api\Storefront\Processor;

use Generated\Api\Storefront\PunchoutSessionsStorefrontResource;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use Spryker\ApiPlatform\Exception\GlueApiException;
use Spryker\ApiPlatform\State\Processor\AbstractStorefrontProcessor;
use Spryker\Client\Oauth\OauthClientInterface;
use SprykerEco\Client\PunchoutGateway\PunchoutGatewayClientInterface;
use SprykerEco\Glue\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;
use Symfony\Component\HttpFoundation\Response;

class PunchoutSessionsStorefrontProcessor extends AbstractStorefrontProcessor
{
    public function __construct(
        protected PunchoutGatewayClientInterface $punchoutGatewayClient,
        protected OauthClientInterface $oauthClient,
    ) {
    }

    protected function processPost(mixed $data): mixed
    {
        return $this->createPunchoutSession($data);
    }

    /**
     * @throws \Spryker\ApiPlatform\Exception\GlueApiException
     */
    protected function createPunchoutSession(
        PunchoutSessionsStorefrontResource $punchoutSessionsStorefrontResource,
    ): PunchoutSessionsStorefrontResource {
        $sessionToken = (string)$punchoutSessionsStorefrontResource->sessionToken;

        $punchoutSessionStartResponseTransfer = $this->punchoutGatewayClient->getPunchoutSessionByToken(
            (new PunchoutSessionStartRequestTransfer())->setSessionToken($sessionToken),
        );

        if (!$punchoutSessionStartResponseTransfer->getIsSuccess()) {
            throw $this->createPunchoutSessionTokenInvalidException();
        }

        $oauthResponseTransfer = $this->oauthClient->processAccessTokenRequest(
            $this->createOauthRequestTransfer($sessionToken),
        );

        if (!$oauthResponseTransfer->getIsValid()) {
            throw $this->createPunchoutSessionTokenInvalidException();
        }

        $punchoutSessionsStorefrontResource->punchoutSessionId = PunchoutGatewayConfig::RESOURCE_PUNCHOUT_SESSIONS;
        $punchoutSessionsStorefrontResource->accessToken = $oauthResponseTransfer->getAccessToken();
        $punchoutSessionsStorefrontResource->tokenType = $oauthResponseTransfer->getTokenType();
        $punchoutSessionsStorefrontResource->expiresIn = $oauthResponseTransfer->getExpiresIn();

        return $this->mapPunchoutSessionContext($punchoutSessionStartResponseTransfer, $punchoutSessionsStorefrontResource);
    }

    protected function createOauthRequestTransfer(string $sessionToken): OauthRequestTransfer
    {
        return (new OauthRequestTransfer())
            ->setGrantType(SharedPunchoutGatewayConfig::GRANT_TYPE_PUNCHOUT_SESSION)
            ->setPunchoutSessionToken($sessionToken)
            ->setGlueAuthenticationRequestContext(
                (new GlueAuthenticationRequestContextTransfer())
                    ->setRequestApplication(SharedPunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION),
            );
    }

    protected function mapPunchoutSessionContext(
        PunchoutSessionStartResponseTransfer $punchoutSessionStartResponseTransfer,
        PunchoutSessionsStorefrontResource $punchoutSessionsStorefrontResource,
    ): PunchoutSessionsStorefrontResource {
        $punchoutSessionsStorefrontResource->cartId = $punchoutSessionStartResponseTransfer->getQuoteOrFail()->getUuid();
        $punchoutSessionsStorefrontResource->storeName = $punchoutSessionStartResponseTransfer->getStoreName();
        $punchoutSessionsStorefrontResource->protocol = $punchoutSessionStartResponseTransfer
            ->getPunchoutSessionOrFail()
            ->getConnectionOrFail()
            ->getProtocolType();

        return $punchoutSessionsStorefrontResource;
    }

    protected function createPunchoutSessionTokenInvalidException(): GlueApiException
    {
        return new GlueApiException(
            Response::HTTP_UNAUTHORIZED,
            PunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_SESSION_TOKEN_INVALID,
            PunchoutGatewayConfig::RESPONSE_DETAIL_PUNCHOUT_SESSION_TOKEN_INVALID,
        );
    }
}
