<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Communication\Plugin\Oauth;

use Codeception\Test\Unit;
use DateTime;
use Generated\Shared\Transfer\OauthUserTransfer;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\Oauth\PunchoutSessionOauthUserProviderPlugin;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayCommunicationTester;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Communication
 * @group Plugin
 * @group Oauth
 * @group PunchoutSessionOauthUserProviderPluginTest
 */
class PunchoutSessionOauthUserProviderPluginTest extends Unit
{
    protected const string USER_IDENTIFIER_KEY_ID_CUSTOMER = 'id_customer';

    protected PunchoutGatewayCommunicationTester $tester;

    public function testGivenValidStorefrontApiSessionTokenWhenGettingUserThenUserIdentifierHasCustomerAndPunchoutMarkerAndTokenIsExpired(): void
    {
        // Arrange
        $punchoutSessionTransfer = $this->tester->haveStorefrontApiPunchoutSession();

        // Act
        $oauthUserTransfer = (new PunchoutSessionOauthUserProviderPlugin())->getUser($this->buildOauthUser($punchoutSessionTransfer->getSessionTokenOrFail()));

        // Assert
        $this->assertTrue($oauthUserTransfer->getIsSuccess());
        $userIdentifier = json_decode((string)$oauthUserTransfer->getUserIdentifier(), true);
        $this->assertSame($punchoutSessionTransfer->getIdCustomer(), $userIdentifier[static::USER_IDENTIFIER_KEY_ID_CUSTOMER]);
        $this->assertNotEmpty($userIdentifier[PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT]);
        $this->assertFalse($this->tester->isPunchoutSessionTokenValid($punchoutSessionTransfer->getSessionTokenOrFail()));
    }

    public function testGivenConsumedSessionTokenWhenGettingUserAgainThenUserIsNotReturned(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession()->getSessionTokenOrFail();
        (new PunchoutSessionOauthUserProviderPlugin())->getUser($this->buildOauthUser($sessionToken));

        // Act
        $oauthUserTransfer = (new PunchoutSessionOauthUserProviderPlugin())->getUser($this->buildOauthUser($sessionToken));

        // Assert
        $this->assertFalse($oauthUserTransfer->getIsSuccess());
    }

    public function testGivenExpiredSessionTokenWhenGettingUserThenUserIsNotReturned(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession([], ['valid_to' => new DateTime('-1 second')])->getSessionTokenOrFail();

        // Act
        $oauthUserTransfer = (new PunchoutSessionOauthUserProviderPlugin())->getUser($this->buildOauthUser($sessionToken));

        // Assert
        $this->assertFalse($oauthUserTransfer->getIsSuccess());
    }

    public function testGivenUnknownSessionTokenWhenGettingUserThenUserIsNotReturned(): void
    {
        // Act
        $oauthUserTransfer = (new PunchoutSessionOauthUserProviderPlugin())->getUser($this->buildOauthUser(uniqid('unknown_')));

        // Assert
        $this->assertFalse($oauthUserTransfer->getIsSuccess());
    }

    public function testGivenSessionTokenOfYvesConnectionWhenGettingUserThenUserIsNotReturnedAndTokenIsExpired(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession(['is_api' => false])->getSessionTokenOrFail();

        // Act
        $oauthUserTransfer = (new PunchoutSessionOauthUserProviderPlugin())->getUser($this->buildOauthUser($sessionToken));

        // Assert
        $this->assertFalse($oauthUserTransfer->getIsSuccess());
        $this->assertFalse($this->tester->isPunchoutSessionTokenValid($sessionToken));
    }

    public function testGivenSessionTokenOfInactiveConnectionWhenGettingUserThenUserIsNotReturnedAndTokenIsExpired(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession(['is_active' => false])->getSessionTokenOrFail();

        // Act
        $oauthUserTransfer = (new PunchoutSessionOauthUserProviderPlugin())->getUser($this->buildOauthUser($sessionToken));

        // Assert
        $this->assertFalse($oauthUserTransfer->getIsSuccess());
        $this->assertFalse($this->tester->isPunchoutSessionTokenValid($sessionToken));
    }

    public function testGivenSessionWithoutCustomerWhenGettingUserThenUserIsNotReturnedAndTokenIsExpired(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession([], ['fk_customer' => null])->getSessionTokenOrFail();

        // Act
        $oauthUserTransfer = (new PunchoutSessionOauthUserProviderPlugin())->getUser($this->buildOauthUser($sessionToken));

        // Assert
        $this->assertFalse($oauthUserTransfer->getIsSuccess());
        $this->assertFalse($this->tester->isPunchoutSessionTokenValid($sessionToken));
    }

    protected function buildOauthUser(string $sessionToken): OauthUserTransfer
    {
        return (new OauthUserTransfer())
            ->setGrantType(PunchoutGatewayConfig::GRANT_TYPE_PUNCHOUT_SESSION)
            ->setPunchoutSessionToken($sessionToken);
    }
}
