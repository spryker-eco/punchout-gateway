<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Spryker\Zed\BusinessOnBehalf\Communication\Plugin\Customer\DefaultCompanyUserCustomerTransferExpanderPlugin;
use Spryker\Zed\CompanyUsersRestApi\Communication\Plugin\OauthCustomerConnector\CompanyUserOauthCustomerIdentifierExpanderPlugin;
use Spryker\Zed\Customer\CustomerDependencyProvider;
use Spryker\Zed\Oauth\OauthDependencyProvider;
use Spryker\Zed\OauthCustomerConnector\OauthCustomerConnectorDependencyProvider;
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

    protected const string GLUE_BACKEND_API_APPLICATION = 'GLUE_BACKEND_API_APPLICATION';

    protected const string ERROR_TYPE_UNSUPPORTED_GRANT_TYPE = 'unsupported_grant_type';

    protected const string ERROR_TYPE_INVALID_REQUEST = 'invalid_request';

    protected const string CUSTOMER_PASSWORD = 'Change123!PunchOut';

    protected const string USER_IDENTIFIER_KEY_ID_COMPANY_USER = 'id_company_user';

    protected const string CUSTOMER_TOKEN_TTL_CHANGED = 'PT10M';

    protected const int CUSTOMER_TOKEN_TTL_CHANGED_IN_SECONDS = 600;

    protected string $oauthClientIdentifier;

    protected PunchoutGatewayBusinessTester $tester;

    protected function _before(): void
    {
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER, [
            new PunchoutSessionOauthRequestGrantTypeConfigurationProviderPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_USER_PROVIDER, [new PunchoutSessionOauthUserProviderPlugin()]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_SCOPE_PROVIDER, [new PunchoutSessionOauthScopeProviderPlugin()]);
        $this->oauthClientIdentifier = $this->tester->haveOauthClient();
    }

    public function testGivenValidStorefrontApiSessionTokenWhenRequestingAccessTokenThenAccessTokenWithPunchoutMarkerAndWithoutRefreshTokenIsIssued(): void
    {
        // Arrange
        $punchoutSessionTransfer = $this->tester->haveStorefrontApiPunchoutSession();

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($punchoutSessionTransfer->getSessionTokenOrFail(), PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION);

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
        $this->assertNull($oauthResponseTransfer->getRefreshToken());
        $this->assertEqualsWithDelta(PunchoutGatewayBusinessTester::CUSTOMER_TOKEN_TTL_IN_SECONDS, $oauthResponseTransfer->getExpiresIn(), 5);
        $userIdentifier = $this->tester->decodeUserIdentifier($oauthResponseTransfer);
        $this->assertEqualsWithDelta(
            strtotime($userIdentifier[PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT]) - time(),
            $oauthResponseTransfer->getExpiresIn(),
            5,
        );
        $this->assertSame($punchoutSessionTransfer->getIdCustomer(), $userIdentifier['id_customer']);
    }

    public function testGivenChangedCustomerTokenTtlWhenRequestingAccessTokenThenAccessTokenHasChangedTtl(): void
    {
        // Arrange
        $this->tester->mockConfigMethod('getStorefrontApiCustomerTokenTtl', static::CUSTOMER_TOKEN_TTL_CHANGED);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_USER_PROVIDER, [
            (new PunchoutSessionOauthUserProviderPlugin())->setBusinessFactory($this->tester->getFactory()),
        ]);
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession()->getSessionTokenOrFail();

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($sessionToken, PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION);

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
        $this->assertEqualsWithDelta(static::CUSTOMER_TOKEN_TTL_CHANGED_IN_SECONDS, $oauthResponseTransfer->getExpiresIn(), 5);
    }

    public function testGivenCustomerWithDefaultSecondCompanyUserWhenRequestingAccessTokenThenIdentifierEqualsPasswordGrantIdentifier(): void
    {
        // Arrange
        $this->registerDefaultCompanyUserExpanderPlugins();
        $customerTransfer = $this->tester->haveConfirmedCustomer([CustomerTransfer::PASSWORD => static::CUSTOMER_PASSWORD]);
        $this->tester->haveCompanyUserOfCustomer($customerTransfer);
        $defaultCompanyUserTransfer = $this->tester->haveCompanyUserOfCustomer($customerTransfer, true, true);
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession([], [], $customerTransfer)->getSessionTokenOrFail();

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($sessionToken, PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION);

        // Assert
        $userIdentifier = $this->tester->decodeUserIdentifier($oauthResponseTransfer);
        $this->assertSame($defaultCompanyUserTransfer->getUuid(), $userIdentifier[static::USER_IDENTIFIER_KEY_ID_COMPANY_USER]);
        unset($userIdentifier[PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT]);
        $this->assertEquals($this->tester->getPasswordGrantUserIdentifier($customerTransfer, static::CUSTOMER_PASSWORD), $userIdentifier);
    }

    public function testGivenConsumedSessionTokenWhenRequestingAccessTokenAgainThenRequestIsInvalid(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession()->getSessionTokenOrFail();
        $this->processAccessTokenRequest($sessionToken, PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION);

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($sessionToken, PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
    }

    public function testGivenNoSessionTokenWhenRequestingAccessTokenThenRequestIsInvalid(): void
    {
        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest(null, PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertSame(static::ERROR_TYPE_INVALID_REQUEST, $oauthResponseTransfer->getErrorOrFail()->getErrorType());
    }

    public function testGivenSessionTokenOfYvesConnectionWhenRequestingAccessTokenThenRequestIsInvalid(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession(['is_api' => false])->getSessionTokenOrFail();

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($sessionToken, PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION);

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

    protected function registerDefaultCompanyUserExpanderPlugins(): void
    {
        $this->tester->setDependency(CustomerDependencyProvider::PLUGINS_CUSTOMER_TRANSFER_EXPANDER, [new DefaultCompanyUserCustomerTransferExpanderPlugin()]);
        $this->tester->setDependency(OauthCustomerConnectorDependencyProvider::PLUGINS_OAUTH_CUSTOMER_IDENTIFIER_EXPANDER, [new CompanyUserOauthCustomerIdentifierExpanderPlugin()]);
    }

    protected function processAccessTokenRequest(?string $sessionToken, ?string $requestApplication): OauthResponseTransfer
    {
        $oauthRequestTransfer = (new OauthRequestTransfer())
            ->setGrantType(PunchoutGatewayConfig::GRANT_TYPE_PUNCHOUT_SESSION)
            ->setClientId($this->oauthClientIdentifier)
            ->setClientSecret(PunchoutGatewayBusinessTester::OAUTH_CLIENT_SECRET)
            ->setPunchoutSessionToken($sessionToken);

        if ($requestApplication !== null) {
            $oauthRequestTransfer->setGlueAuthenticationRequestContext(
                (new GlueAuthenticationRequestContextTransfer())->setRequestApplication($requestApplication),
            );
        }

        return $this->getLocator()->oauth()->facade()->processAccessTokenRequest($oauthRequestTransfer);
    }
}
