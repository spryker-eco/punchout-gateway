<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business\Session;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use SprykerEco\Zed\PunchoutGateway\Business\Session\SessionTokenGenerator;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group Session
 * @group SessionTokenGeneratorTest
 */
class SessionTokenGeneratorTest extends Unit
{
    protected const int YVES_TOKEN_VALIDITY_IN_SECONDS = 600;

    protected const int STOREFRONT_API_TOKEN_VALIDITY_IN_SECONDS = 60;

    /**
     * @dataProvider tokenLengthDataProvider
     */
    public function testGivenConfiguredTokenLengthWhenAddingSessionTokenThenTokenHasExactlyThisNumberOfCharacters(int $tokenLength): void
    {
        // Arrange
        $sessionTokenGenerator = new SessionTokenGenerator($this->createConfigMock($tokenLength));

        // Act
        $punchoutSessionTransfer = $sessionTokenGenerator->addSessionToken(new PunchoutSessionTransfer(), false);

        // Assert
        $this->assertMatchesRegularExpression(sprintf('/^[0-9a-f]{%d}$/', $tokenLength), $punchoutSessionTransfer->getSessionTokenOrFail());
    }

    public function testGivenYvesConnectionWhenAddingSessionTokenThenValidToUsesTheBackOfficeTokenValidity(): void
    {
        // Arrange
        $sessionTokenGenerator = new SessionTokenGenerator($this->createConfigMock(32));

        // Act
        $punchoutSessionTransfer = $sessionTokenGenerator->addSessionToken(new PunchoutSessionTransfer(), false);

        // Assert
        $this->assertValidToIsInSeconds(static::YVES_TOKEN_VALIDITY_IN_SECONDS, $punchoutSessionTransfer);
    }

    public function testGivenStorefrontApiConnectionWhenAddingSessionTokenThenValidToUsesTheStorefrontApiTokenValidity(): void
    {
        // Arrange
        $sessionTokenGenerator = new SessionTokenGenerator($this->createConfigMock(32));

        // Act
        $punchoutSessionTransfer = $sessionTokenGenerator->addSessionToken(new PunchoutSessionTransfer(), true);

        // Assert
        $this->assertValidToIsInSeconds(static::STOREFRONT_API_TOKEN_VALIDITY_IN_SECONDS, $punchoutSessionTransfer);
    }

    /**
     * @return array<string, array<int>>
     */
    protected function tokenLengthDataProvider(): array
    {
        return [
            'minimum length' => [16],
            'default length' => [32],
            'odd length' => [33],
            'maximum length' => [128],
        ];
    }

    protected function createConfigMock(int $tokenLength): PunchoutGatewayConfig
    {
        $configMock = $this->createMock(PunchoutGatewayConfig::class);
        $configMock->method('getSessionTokenLength')->willReturn($tokenLength);
        $configMock->method('getSessionTokenValidityInSeconds')->willReturn(static::YVES_TOKEN_VALIDITY_IN_SECONDS);
        $configMock->method('getStorefrontApiSessionTokenValidityInSeconds')->willReturn(static::STOREFRONT_API_TOKEN_VALIDITY_IN_SECONDS);

        return $configMock;
    }

    protected function assertValidToIsInSeconds(int $expectedValidityInSeconds, PunchoutSessionTransfer $punchoutSessionTransfer): void
    {
        $validityInSeconds = strtotime($punchoutSessionTransfer->getValidToOrFail()) - time();

        $this->assertGreaterThanOrEqual($expectedValidityInSeconds - 5, $validityInSeconds);
        $this->assertLessThanOrEqual($expectedValidityInSeconds, $validityInSeconds);
    }
}
