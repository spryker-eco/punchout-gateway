<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthAccessTokenValidationRequestTransfer;
use Generated\Shared\Transfer\OauthClientTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Spryker\Zed\Oauth\OauthDependencyProvider;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\Oauth\PunchoutSessionOauthRequestGrantTypeConfigurationProviderPlugin;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\Oauth\PunchoutSessionOauthScopeProviderPlugin;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\Oauth\PunchoutSessionOauthUserProviderPlugin;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayBusinessTester;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group ProcessPunchoutSessionAccessTokenRequestTest
 */
class ProcessPunchoutSessionAccessTokenRequestTest extends Unit
{
    use LocatorHelperTrait;

    protected const string GLUE_STOREFRONT_API_APPLICATION = 'GLUE_STOREFRONT_API_APPLICATION';

    protected const string GLUE_BACKEND_API_APPLICATION = 'GLUE_BACKEND_API_APPLICATION';

    protected const string ERROR_TYPE_UNSUPPORTED_GRANT_TYPE = 'unsupported_grant_type';

    protected const string ERROR_TYPE_INVALID_REQUEST = 'invalid_request';

    protected const string TOKEN_TYPE_BEARER = 'Bearer';

    protected const int CUSTOMER_TOKEN_TTL_IN_SECONDS = 3600;

    protected const string OAUTH_CLIENT_SECRET = 'punchout-test-secret';

    protected string $oauthClientIdentifier;

    protected PunchoutGatewayBusinessTester $tester;

    protected function _before(): void
    {
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER, [
            new PunchoutSessionOauthRequestGrantTypeConfigurationProviderPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_USER_PROVIDER, [new PunchoutSessionOauthUserProviderPlugin()]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_SCOPE_PROVIDER, [new PunchoutSessionOauthScopeProviderPlugin()]);
        $this->oauthClientIdentifier = $this->haveOauthClient();
    }

    public function testGivenValidStorefrontApiSessionTokenWhenRequestingAccessTokenThenAccessTokenWithPunchoutMarkerAndWithoutRefreshTokenIsIssued(): void
    {
        // Arrange
        $punchoutSessionTransfer = $this->tester->haveStorefrontApiPunchoutSession();

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($punchoutSessionTransfer->getSessionTokenOrFail(), static::GLUE_STOREFRONT_API_APPLICATION);

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
        $this->assertNull($oauthResponseTransfer->getRefreshToken());
        $this->assertEqualsWithDelta(static::CUSTOMER_TOKEN_TTL_IN_SECONDS, $oauthResponseTransfer->getExpiresIn(), 5);
        $userIdentifier = $this->decodeUserIdentifier($oauthResponseTransfer);
        $this->assertSame($punchoutSessionTransfer->getIdPunchoutSession(), $userIdentifier[PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_ID_PUNCHOUT_SESSION]);
        $this->assertNotEmpty($userIdentifier[PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT]);
        $this->assertSame($punchoutSessionTransfer->getIdCustomer(), $userIdentifier['id_customer']);
    }

    public function testGivenConsumedSessionTokenWhenRequestingAccessTokenAgainThenRequestIsInvalid(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession()->getSessionTokenOrFail();
        $this->processAccessTokenRequest($sessionToken, static::GLUE_STOREFRONT_API_APPLICATION);

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($sessionToken, static::GLUE_STOREFRONT_API_APPLICATION);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
    }

    public function testGivenNoSessionTokenWhenRequestingAccessTokenThenRequestIsInvalid(): void
    {
        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest(null, static::GLUE_STOREFRONT_API_APPLICATION);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertSame(static::ERROR_TYPE_INVALID_REQUEST, $oauthResponseTransfer->getErrorOrFail()->getErrorType());
    }

    public function testGivenSessionTokenOfYvesConnectionWhenRequestingAccessTokenThenRequestIsInvalid(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession(['is_api' => false])->getSessionTokenOrFail();

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($sessionToken, static::GLUE_STOREFRONT_API_APPLICATION);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
    }

    public function testGivenNoRequestContextWhenRequestingAccessTokenThenGrantTypeIsUnsupportedAndTokenStaysValid(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession()->getSessionTokenOrFail();

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($sessionToken, null);

        // Assert
        $this->assertSame(static::ERROR_TYPE_UNSUPPORTED_GRANT_TYPE, $oauthResponseTransfer->getErrorOrFail()->getErrorType());
        $this->assertTrue($this->tester->isPunchoutSessionTokenValid($sessionToken));
    }

    public function testGivenBackendApiRequestContextWhenRequestingAccessTokenThenGrantTypeIsUnsupportedAndTokenStaysValid(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession()->getSessionTokenOrFail();

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($sessionToken, static::GLUE_BACKEND_API_APPLICATION);

        // Assert
        $this->assertSame(static::ERROR_TYPE_UNSUPPORTED_GRANT_TYPE, $oauthResponseTransfer->getErrorOrFail()->getErrorType());
        $this->assertTrue($this->tester->isPunchoutSessionTokenValid($sessionToken));
    }

    protected function processAccessTokenRequest(?string $sessionToken, ?string $requestApplication): OauthResponseTransfer
    {
        $oauthRequestTransfer = (new OauthRequestTransfer())
            ->setGrantType(PunchoutGatewayConfig::GRANT_TYPE_PUNCHOUT_SESSION)
            ->setClientId($this->oauthClientIdentifier)
            ->setClientSecret(static::OAUTH_CLIENT_SECRET)
            ->setPunchoutSessionToken($sessionToken);

        if ($requestApplication !== null) {
            $oauthRequestTransfer->setGlueAuthenticationRequestContext(
                (new GlueAuthenticationRequestContextTransfer())->setRequestApplication($requestApplication),
            );
        }

        return $this->getLocator()->oauth()->facade()->processAccessTokenRequest($oauthRequestTransfer);
    }

    protected function haveOauthClient(): string
    {
        return $this->getLocator()->oauth()->facade()->saveClient(
            (new OauthClientTransfer())
                ->setIdentifier(uniqid('punchout-test-client-'))
                ->setName('PunchOut test client')
                ->setSecret(password_hash(static::OAUTH_CLIENT_SECRET, PASSWORD_BCRYPT))
                ->setIsConfidential(true),
        )->getIdentifierOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeUserIdentifier(OauthResponseTransfer $oauthResponseTransfer): array
    {
        $validationResponseTransfer = $this->getLocator()->oauth()->facade()->validateAccessToken(
            (new OauthAccessTokenValidationRequestTransfer())
                ->setAccessToken($oauthResponseTransfer->getAccessToken())
                ->setType(static::TOKEN_TYPE_BEARER),
        );

        return json_decode((string)$validationResponseTransfer->getOauthUserId(), true);
    }
}
