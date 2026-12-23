<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Client\PunchoutGateway\Plugin\Oauth;

use Codeception\Test\Unit;
use DateTimeImmutable;
use Generated\Shared\Transfer\OauthRequestTransfer;
use SprykerEco\Client\PunchoutGateway\Plugin\Oauth\PunchoutCompanyUserOauthRequestExpanderPlugin;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @group SprykerEcoTest
 * @group Client
 * @group PunchoutGateway
 * @group Plugin
 * @group Oauth
 * @group PunchoutCompanyUserOauthRequestExpanderPluginTest
 */
class PunchoutCompanyUserOauthRequestExpanderPluginTest extends Unit
{
    protected const string PUNCHOUT_EXPIRES_AT_REMAINING = '+1 year';

    protected const string GRANT_TYPE_PASSWORD = 'password';

    protected const string CLAIM_KEY_ID_CUSTOMER = 'id_customer';

    protected const int ID_CUSTOMER = 42;

    public function testGivenIdCompanyUserRequestWithPunchoutMarkerWhenExpandingThenPunchoutValuesAndStorefrontApiContextAreSet(): void
    {
        // Arrange
        $punchoutExpiresAt = $this->formatPunchoutExpiresAt();
        $oauthRequestTransfer = $this->createOauthRequestTransfer(PunchoutGatewayConfig::GRANT_TYPE_ID_COMPANY_USER, $this->createPunchoutClaims($punchoutExpiresAt));

        // Act
        $result = (new PunchoutCompanyUserOauthRequestExpanderPlugin())->expand($oauthRequestTransfer);

        // Assert
        $this->assertSame($punchoutExpiresAt, $result->getPunchoutExpiresAt());
        $this->assertSame(PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION, $result->getGlueAuthenticationRequestContextOrFail()->getRequestApplication());
    }

    public function testGivenIdCompanyUserRequestWithoutPunchoutMarkerWhenExpandingThenRequestIsNotChanged(): void
    {
        // Arrange
        $oauthRequestTransfer = $this->createOauthRequestTransfer(PunchoutGatewayConfig::GRANT_TYPE_ID_COMPANY_USER, [static::CLAIM_KEY_ID_CUSTOMER => static::ID_CUSTOMER]);
        $expectedOauthRequestData = $oauthRequestTransfer->toArray();

        // Act
        $result = (new PunchoutCompanyUserOauthRequestExpanderPlugin())->expand($oauthRequestTransfer);

        // Assert
        $this->assertSame($expectedOauthRequestData, $result->toArray());
    }

    public function testGivenOtherGrantTypeWithPunchoutMarkerWhenExpandingThenRequestIsNotChanged(): void
    {
        // Arrange
        $oauthRequestTransfer = $this->createOauthRequestTransfer(static::GRANT_TYPE_PASSWORD, $this->createPunchoutClaims($this->formatPunchoutExpiresAt()));
        $expectedOauthRequestData = $oauthRequestTransfer->toArray();

        // Act
        $result = (new PunchoutCompanyUserOauthRequestExpanderPlugin())->expand($oauthRequestTransfer);

        // Assert
        $this->assertSame($expectedOauthRequestData, $result->toArray());
    }

    /**
     * @param array<string, mixed> $identityClaims
     */
    protected function createOauthRequestTransfer(string $grantType, array $identityClaims): OauthRequestTransfer
    {
        return (new OauthRequestTransfer())
            ->setGrantType($grantType)
            ->setIdentityClaims($identityClaims);
    }

    /**
     * @return array<string, mixed>
     */
    protected function createPunchoutClaims(string $punchoutExpiresAt): array
    {
        return [
            static::CLAIM_KEY_ID_CUSTOMER => static::ID_CUSTOMER,
            PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT => $punchoutExpiresAt,
        ];
    }

    protected function formatPunchoutExpiresAt(): string
    {
        return (new DateTimeImmutable(static::PUNCHOUT_EXPIRES_AT_REMAINING))->format(DATE_ATOM);
    }
}
