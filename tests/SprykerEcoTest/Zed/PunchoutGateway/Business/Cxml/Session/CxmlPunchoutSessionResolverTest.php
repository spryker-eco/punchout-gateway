<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business\Cxml\Session;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutCxmlSetupRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionDataTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\PunchoutSetupRequestTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerEco\Zed\PunchoutGateway\Business\Cxml\Session\CxmlPunchoutSessionResolver;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group Cxml
 * @group Session
 * @group CxmlPunchoutSessionResolverTest
 */
class CxmlPunchoutSessionResolverTest extends Unit
{
    /**
     * @dataProvider tokenLengthDataProvider
     */
    public function testGivenConfiguredTokenLengthWhenResolvingSessionThenTokenHasExactlyThisNumberOfCharacters(int $tokenLength): void
    {
        // Arrange
        $configMock = $this->createMock(PunchoutGatewayConfig::class);
        $configMock->method('getSessionTokenLength')->willReturn($tokenLength);
        $configMock->method('getSessionTokenValidityInSeconds')->willReturn(600);

        // Act
        $punchoutSessionTransfer = (new CxmlPunchoutSessionResolver($configMock))->resolve(
            (new PunchoutSessionTransfer())->setPunchoutData(new PunchoutSessionDataTransfer()),
            (new PunchoutSetupRequestTransfer())->setCxmlSetupRequest(new PunchoutCxmlSetupRequestTransfer()),
            new QuoteTransfer(),
        );

        // Assert
        $this->assertMatchesRegularExpression(sprintf('/^[0-9a-f]{%d}$/', $tokenLength), $punchoutSessionTransfer->getSessionTokenOrFail());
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
}
