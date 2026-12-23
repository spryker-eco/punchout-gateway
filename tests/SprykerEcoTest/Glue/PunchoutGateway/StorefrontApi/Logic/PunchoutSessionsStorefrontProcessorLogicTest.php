<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Glue\PunchoutGateway\StorefrontApi\Logic;

use Generated\Api\Storefront\PunchoutSessionsStorefrontResource;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Client\Oauth\OauthClientInterface;
use SprykerEco\Client\PunchoutGateway\PunchoutGatewayClientInterface;
use SprykerEco\Glue\PunchoutGateway\Api\Storefront\Processor\PunchoutSessionsStorefrontProcessor;
use SprykerEco\Glue\PunchoutGateway\PunchoutGatewayConfig as GluePunchoutGatewayConfig;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEcoTest\Glue\PunchoutGateway\StorefrontApi\PunchoutGatewayApiPlatformTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * @group SprykerEcoTest
 * @group Glue
 * @group PunchoutGateway
 * @group StorefrontApi
 * @group Logic
 * @group PunchoutSessionsStorefrontProcessorLogicTest
 */
class PunchoutSessionsStorefrontProcessorLogicTest extends StorefrontApiTestCase
{
    protected const string SESSION_TOKEN = '3f9c2a7b1e5d4c8a9b0f6e2d1c7a5b3e';

    protected const string CART_ID = '8ef901fe-fe47-5569-9668-2db890dbee6d';

    protected const string STORE_NAME = 'DE';

    protected const string ACCESS_TOKEN = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9';

    protected const string TOKEN_TYPE = 'Bearer';

    protected const int EXPIRES_IN = 3600;

    protected const string PROPERTY_SESSION_TOKEN = 'sessionToken';

    protected PunchoutGatewayApiPlatformTester $tester;

    protected ?OauthRequestTransfer $sentOauthRequestTransfer = null;

    protected ?PunchoutSessionStartRequestTransfer $sentPunchoutSessionStartRequestTransfer = null;

    public function testGivenValidSessionTokenWhenPostingThenResourceHasAccessTokenAndSessionContext(): void
    {
        // Arrange
        $this->stubPunchoutGatewayClient($this->createSuccessfulSessionContext());
        $this->stubOauthClient($this->createValidOauthResponse());

        // Act
        $resource = $this->processSessionToken();

        // Assert
        $this->assertSame(GluePunchoutGatewayConfig::RESOURCE_PUNCHOUT_SESSIONS, $resource->punchoutSessionId);
        $this->assertSame(static::ACCESS_TOKEN, $resource->accessToken);
        $this->assertSame(static::TOKEN_TYPE, $resource->tokenType);
        $this->assertSame(static::EXPIRES_IN, $resource->expiresIn);
        $this->assertSame(static::CART_ID, $resource->cartId);
        $this->assertSame(static::STORE_NAME, $resource->storeName);
        $this->assertSame(PunchoutGatewayConfig::PROTOCOL_TYPE_OCI, $resource->protocol);
    }

    public function testGivenValidSessionTokenWhenPostingThenOauthRequestHasPunchoutGrantTokenAndStorefrontApiContext(): void
    {
        // Arrange
        $this->stubPunchoutGatewayClient($this->createSuccessfulSessionContext());
        $this->stubOauthClient($this->createValidOauthResponse());

        // Act
        $this->processSessionToken();

        // Assert
        $this->assertSame(static::SESSION_TOKEN, $this->sentPunchoutSessionStartRequestTransfer->getSessionToken());
        $this->assertSame(PunchoutGatewayConfig::GRANT_TYPE_PUNCHOUT_SESSION, $this->sentOauthRequestTransfer->getGrantType());
        $this->assertSame(static::SESSION_TOKEN, $this->sentOauthRequestTransfer->getPunchoutSessionToken());
        $this->assertSame(
            PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION,
            $this->sentOauthRequestTransfer->getGlueAuthenticationRequestContext()->getRequestApplication(),
        );
    }

    public function testGivenInvalidSessionTokenWhenPostingThenUnauthorizedWithCode4801IsThrownAndGrantIsNotCalled(): void
    {
        // Arrange
        $this->stubPunchoutGatewayClient((new PunchoutSessionStartResponseTransfer())->setIsSuccess(false));
        $this->stubOauthClient($this->createValidOauthResponse());

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithCode(
            Response::HTTP_UNAUTHORIZED,
            GluePunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_SESSION_TOKEN_INVALID,
            fn () => $this->processSessionToken(),
        );
        $this->assertNull($this->sentOauthRequestTransfer);
    }

    public function testGivenRejectedGrantWhenPostingThenUnauthorizedWithCode4801IsThrown(): void
    {
        // Arrange
        $this->stubPunchoutGatewayClient($this->createSuccessfulSessionContext());
        $this->stubOauthClient((new OauthResponseTransfer())->setIsValid(false));

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithCode(
            Response::HTTP_UNAUTHORIZED,
            GluePunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_SESSION_TOKEN_INVALID,
            fn () => $this->processSessionToken(),
        );
    }

    protected function processSessionToken(): PunchoutSessionsStorefrontResource
    {
        return $this->tester->getProcessor(PunchoutSessionsStorefrontProcessor::class)->process(
            $this->tester->getResource(PunchoutSessionsStorefrontResource::class, [static::PROPERTY_SESSION_TOKEN => static::SESSION_TOKEN]),
            $this->tester->getPostOperation(PunchoutSessionsStorefrontResource::class),
        );
    }

    protected function stubPunchoutGatewayClient(PunchoutSessionStartResponseTransfer $punchoutSessionStartResponseTransfer): void
    {
        $this->tester->setService(
            PunchoutGatewayClientInterface::class,
            $this->tester->createClientStub(PunchoutGatewayClientInterface::class, [
                'getPunchoutSessionByToken' => function (PunchoutSessionStartRequestTransfer $punchoutSessionStartRequestTransfer) use ($punchoutSessionStartResponseTransfer): PunchoutSessionStartResponseTransfer {
                    $this->sentPunchoutSessionStartRequestTransfer = $punchoutSessionStartRequestTransfer;

                    return $punchoutSessionStartResponseTransfer;
                },
            ]),
        );
    }

    protected function stubOauthClient(OauthResponseTransfer $oauthResponseTransfer): void
    {
        $this->tester->setService(
            OauthClientInterface::class,
            $this->tester->createClientStub(OauthClientInterface::class, [
                'processAccessTokenRequest' => function (OauthRequestTransfer $oauthRequestTransfer) use ($oauthResponseTransfer): OauthResponseTransfer {
                    $this->sentOauthRequestTransfer = $oauthRequestTransfer;

                    return $oauthResponseTransfer;
                },
            ]),
        );
    }

    protected function createSuccessfulSessionContext(): PunchoutSessionStartResponseTransfer
    {
        return (new PunchoutSessionStartResponseTransfer())
            ->setIsSuccess(true)
            ->setStoreName(static::STORE_NAME)
            ->setQuote((new QuoteTransfer())->setUuid(static::CART_ID))
            ->setPunchoutSession(
                (new PunchoutSessionTransfer())->setConnection(
                    (new PunchoutConnectionTransfer())->setProtocolType(PunchoutGatewayConfig::PROTOCOL_TYPE_OCI),
                ),
            );
    }

    protected function createValidOauthResponse(): OauthResponseTransfer
    {
        return (new OauthResponseTransfer())
            ->setIsValid(true)
            ->setAccessToken(static::ACCESS_TOKEN)
            ->setTokenType(static::TOKEN_TYPE)
            ->setExpiresIn(static::EXPIRES_IN);
    }
}
