<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business;

use Codeception\Test\Unit;
use DateInterval;
use DateTimeImmutable;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Spryker\Zed\Oauth\OauthConfig;
use Spryker\Zed\Oauth\OauthDependencyProvider;
use Spryker\Zed\OauthCompanyUser\Communication\Plugin\Oauth\CompanyUserOauthScopeProviderPlugin;
use Spryker\Zed\OauthCompanyUser\Communication\Plugin\Oauth\CompanyUserOauthUserProviderPlugin;
use Spryker\Zed\OauthCompanyUser\Communication\Plugin\Oauth\IdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\Oauth\PunchoutIdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayBusinessTester;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group ProcessPunchoutIdCompanyUserAccessTokenRequestTest
 */
class ProcessPunchoutIdCompanyUserAccessTokenRequestTest extends Unit
{
    use LocatorHelperTrait;

    protected const int PUNCHOUT_SESSION_REMAINING_SECONDS = 1800;

    protected const string PUNCHOUT_EXPIRES_AT_REACHED = '-1 minute';

    protected const string USER_IDENTIFIER_KEY_UUID_COMPANY_USER = 'uuid_company_user';

    protected const string ERROR_TYPE_INVALID_REQUEST = 'invalid_request';

    protected string $oauthClientIdentifier;

    protected PunchoutGatewayBusinessTester $tester;

    protected function _before(): void
    {
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER, [
            new PunchoutIdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin(),
            new IdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_USER_PROVIDER, [new CompanyUserOauthUserProviderPlugin()]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_SCOPE_PROVIDER, [new CompanyUserOauthScopeProviderPlugin()]);
        $this->oauthClientIdentifier = $this->tester->haveOauthClient();
    }

    public function testGivenPunchoutMarkerWhenRequestingCompanyUserAccessTokenThenAccessTokenUntilPunchoutSessionEndWithoutRefreshTokenIsIssued(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserOfCustomer($this->tester->haveCustomer());
        $punchoutExpiresAt = $this->formatPunchoutExpiresAt(sprintf('+%d seconds', static::PUNCHOUT_SESSION_REMAINING_SECONDS));

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($companyUserTransfer, $companyUserTransfer, $punchoutExpiresAt);

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
        $this->assertNull($oauthResponseTransfer->getRefreshToken());
        $this->assertEqualsWithDelta(static::PUNCHOUT_SESSION_REMAINING_SECONDS, $oauthResponseTransfer->getExpiresIn(), 5);
        $userIdentifier = $this->tester->decodeUserIdentifier($oauthResponseTransfer);
        $this->assertSame($punchoutExpiresAt, $userIdentifier[PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT]);
        $this->assertSame($companyUserTransfer->getUuid(), $userIdentifier[static::USER_IDENTIFIER_KEY_UUID_COMPANY_USER]);
    }

    public function testGivenNoPunchoutMarkerWhenRequestingCompanyUserAccessTokenThenCoreGrantIssuesRefreshTokenWithGlobalTtl(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserOfCustomer($this->tester->haveCustomer());

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($companyUserTransfer, $companyUserTransfer, null);

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
        $this->assertNotNull($oauthResponseTransfer->getRefreshToken());
        $this->assertEqualsWithDelta($this->getGlobalAccessTokenTtlInSeconds(), $oauthResponseTransfer->getExpiresIn(), 5);
        $this->assertArrayNotHasKey(PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT, $this->tester->decodeUserIdentifier($oauthResponseTransfer));
    }

    public function testGivenCompanyUserOfAnotherCustomerWhenRequestingCompanyUserAccessTokenWithPunchoutMarkerThenRequestIsInvalid(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserOfCustomer($this->tester->haveCustomer());
        $otherCompanyUserTransfer = $this->tester->haveCompanyUserOfCustomer($this->tester->haveCustomer());
        $punchoutExpiresAt = $this->formatPunchoutExpiresAt(sprintf('+%d seconds', static::PUNCHOUT_SESSION_REMAINING_SECONDS));

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($companyUserTransfer, $otherCompanyUserTransfer, $punchoutExpiresAt);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
    }

    public function testGivenInactiveCompanyUserWhenRequestingCompanyUserAccessTokenWithPunchoutMarkerThenRequestIsInvalid(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserOfCustomer($this->tester->haveCustomer(), false);
        $punchoutExpiresAt = $this->formatPunchoutExpiresAt(sprintf('+%d seconds', static::PUNCHOUT_SESSION_REMAINING_SECONDS));

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($companyUserTransfer, $companyUserTransfer, $punchoutExpiresAt);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
    }

    public function testGivenReachedPunchoutSessionEndWhenRequestingCompanyUserAccessTokenThenRequestIsInvalid(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserOfCustomer($this->tester->haveCustomer());
        $punchoutExpiresAt = $this->formatPunchoutExpiresAt(static::PUNCHOUT_EXPIRES_AT_REACHED);

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($companyUserTransfer, $companyUserTransfer, $punchoutExpiresAt);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertSame(static::ERROR_TYPE_INVALID_REQUEST, $oauthResponseTransfer->getErrorOrFail()->getErrorType());
    }

    public function testGivenNoPunchoutProviderPluginWhenRequestingCompanyUserAccessTokenWithPunchoutMarkerThenCoreGrantIssuesRefreshToken(): void
    {
        // Arrange
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER, [
            new IdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin(),
        ]);
        $companyUserTransfer = $this->tester->haveCompanyUserOfCustomer($this->tester->haveCustomer());
        $punchoutExpiresAt = $this->formatPunchoutExpiresAt(sprintf('+%d seconds', static::PUNCHOUT_SESSION_REMAINING_SECONDS));

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($companyUserTransfer, $companyUserTransfer, $punchoutExpiresAt);

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
        $this->assertNotNull($oauthResponseTransfer->getRefreshToken());
    }

    protected function processAccessTokenRequest(
        CompanyUserTransfer $requestingCompanyUserTransfer,
        CompanyUserTransfer $requestedCompanyUserTransfer,
        ?string $punchoutExpiresAt,
    ): OauthResponseTransfer {
        $oauthRequestTransfer = (new OauthRequestTransfer())
            ->setGrantType(PunchoutGatewayConfig::GRANT_TYPE_ID_COMPANY_USER)
            ->setClientId($this->oauthClientIdentifier)
            ->setClientSecret(PunchoutGatewayBusinessTester::OAUTH_CLIENT_SECRET)
            ->setCustomerReference($requestingCompanyUserTransfer->getCustomerOrFail()->getCustomerReference())
            ->setIdCompanyUser($requestedCompanyUserTransfer->getUuid())
            ->setPunchoutExpiresAt($punchoutExpiresAt)
            ->setGlueAuthenticationRequestContext(
                (new GlueAuthenticationRequestContextTransfer())->setRequestApplication(PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION),
            );

        return $this->getLocator()->oauth()->facade()->processAccessTokenRequest($oauthRequestTransfer);
    }

    protected function getGlobalAccessTokenTtlInSeconds(): int
    {
        return (new DateTimeImmutable('@0'))->add(new DateInterval((new OauthConfig())->getAccessTokenTTL()))->getTimestamp();
    }

    protected function formatPunchoutExpiresAt(string $modifier): string
    {
        return (new DateTimeImmutable($modifier))->format(DATE_ATOM);
    }
}
