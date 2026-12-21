<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Client\PunchoutGateway\PunchoutGatewayClient;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;
use SprykerEco\Client\PunchoutGateway\PunchoutGatewayClient;
use SprykerEco\Client\PunchoutGateway\PunchoutGatewayDependencyProvider;
use SprykerEcoTest\Client\PunchoutGateway\PunchoutGatewayClientTester;

/**
 * @group SprykerEcoTest
 * @group Client
 * @group PunchoutGateway
 * @group PunchoutGatewayClient
 * @group GetPunchoutSessionByTokenTest
 */
class GetPunchoutSessionByTokenTest extends Unit
{
    protected const string GATEWAY_URL = '/punchout-gateway/gateway/get-punchout-session-by-token';

    protected PunchoutGatewayClientTester $tester;

    public function testGivenSessionTokenWhenReadingSessionThenZedGatewayResponseIsReturned(): void
    {
        // Arrange
        $requestTransfer = (new PunchoutSessionStartRequestTransfer())->setSessionToken('test-session-token');
        $responseTransfer = (new PunchoutSessionStartResponseTransfer())->setIsSuccess(true)->setStoreName('DE');
        $this->mockZedRequestClient($requestTransfer, $responseTransfer);

        // Act
        $result = (new PunchoutGatewayClient())->getPunchoutSessionByToken($requestTransfer);

        // Assert
        $this->assertSame($responseTransfer, $result);
    }

    protected function mockZedRequestClient(
        PunchoutSessionStartRequestTransfer $requestTransfer,
        PunchoutSessionStartResponseTransfer $responseTransfer,
    ): void {
        $zedRequestClientMock = $this->createMock(ZedRequestClientInterface::class);
        $zedRequestClientMock->expects($this->once())
            ->method('call')
            ->with(static::GATEWAY_URL, $requestTransfer)
            ->willReturn($responseTransfer);

        $this->tester->setDependency(PunchoutGatewayDependencyProvider::CLIENT_ZED_REQUEST, $zedRequestClientMock);
    }
}
