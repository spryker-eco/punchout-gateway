<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business;

use Codeception\Test\Unit;
use DateTime;
use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayBusinessTester;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group ConsumePunchoutSessionTokenTest
 */
class ConsumePunchoutSessionTokenTest extends Unit
{
    protected PunchoutGatewayBusinessTester $tester;

    public function testGivenValidStorefrontApiSessionTokenWhenConsumingThenSessionContextIsReturnedAndTokenIsExpired(): void
    {
        // Arrange
        $punchoutSessionTransfer = $this->tester->haveStorefrontApiPunchoutSession();

        // Act
        $responseTransfer = $this->tester->getFacade()->consumePunchoutSessionToken($this->buildRequest($punchoutSessionTransfer->getSessionTokenOrFail()));

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccess());
        $this->assertSame($punchoutSessionTransfer->getIdCustomer(), $responseTransfer->getCustomerOrFail()->getIdCustomer());
        $this->assertSame($punchoutSessionTransfer->getIdPunchoutSession(), $responseTransfer->getPunchoutSessionOrFail()->getIdPunchoutSession());
        $this->assertNotNull($responseTransfer->getStoreName());
        $this->assertFalse($this->tester->isPunchoutSessionTokenValid($punchoutSessionTransfer->getSessionTokenOrFail()));
    }

    public function testGivenConsumedSessionTokenWhenConsumingAgainThenErrorIsReturned(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession()->getSessionTokenOrFail();
        $this->tester->getFacade()->consumePunchoutSessionToken($this->buildRequest($sessionToken));

        // Act
        $responseTransfer = $this->tester->getFacade()->consumePunchoutSessionToken($this->buildRequest($sessionToken));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
    }

    public function testGivenExpiredSessionTokenWhenConsumingThenErrorIsReturned(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession([], ['valid_to' => new DateTime('-1 second')])->getSessionTokenOrFail();

        // Act
        $responseTransfer = $this->tester->getFacade()->consumePunchoutSessionToken($this->buildRequest($sessionToken));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
    }

    public function testGivenUnknownSessionTokenWhenConsumingThenErrorIsReturned(): void
    {
        // Act
        $responseTransfer = $this->tester->getFacade()->consumePunchoutSessionToken($this->buildRequest(uniqid('unknown_')));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
    }

    public function testGivenSessionTokenOfYvesConnectionWhenConsumingThenErrorIsReturnedAndTokenIsExpired(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession(['is_api' => false])->getSessionTokenOrFail();

        // Act
        $responseTransfer = $this->tester->getFacade()->consumePunchoutSessionToken($this->buildRequest($sessionToken));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertFalse($this->tester->isPunchoutSessionTokenValid($sessionToken));
    }

    public function testGivenSessionTokenOfInactiveConnectionWhenConsumingThenErrorIsReturnedAndTokenIsExpired(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession(['is_active' => false])->getSessionTokenOrFail();

        // Act
        $responseTransfer = $this->tester->getFacade()->consumePunchoutSessionToken($this->buildRequest($sessionToken));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertFalse($this->tester->isPunchoutSessionTokenValid($sessionToken));
    }

    public function testGivenSessionWithoutCustomerWhenConsumingThenErrorIsReturnedAndTokenIsExpired(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession([], ['fk_customer' => null])->getSessionTokenOrFail();

        // Act
        $responseTransfer = $this->tester->getFacade()->consumePunchoutSessionToken($this->buildRequest($sessionToken));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertFalse($this->tester->isPunchoutSessionTokenValid($sessionToken));
    }

    protected function buildRequest(string $sessionToken): PunchoutSessionStartRequestTransfer
    {
        return (new PunchoutSessionStartRequestTransfer())->setSessionToken($sessionToken);
    }
}
