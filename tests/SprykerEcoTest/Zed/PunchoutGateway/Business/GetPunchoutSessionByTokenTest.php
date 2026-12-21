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
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayBusinessTester;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group GetPunchoutSessionByTokenTest
 */
class GetPunchoutSessionByTokenTest extends Unit
{
    protected PunchoutGatewayBusinessTester $tester;

    public function testGivenValidStorefrontApiSessionTokenWhenReadingThenSessionContextIsReturnedAndTokenStaysValid(): void
    {
        // Arrange
        $punchoutSessionTransfer = $this->tester->haveStorefrontApiPunchoutSession();

        // Act
        $responseTransfer = $this->tester->getFacade()->getPunchoutSessionByToken($this->buildRequest($punchoutSessionTransfer->getSessionTokenOrFail()));

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccess());
        $this->assertSame(PunchoutGatewayConfig::PROTOCOL_TYPE_CXML, $responseTransfer->getPunchoutSessionOrFail()->getConnectionOrFail()->getProtocolType());
        $this->assertSame($punchoutSessionTransfer->getIdQuote(), $responseTransfer->getQuoteOrFail()->getIdQuote());
        $this->assertNotNull($responseTransfer->getQuoteOrFail()->getUuid());
        $this->assertNotNull($responseTransfer->getStoreName());
        $this->assertTrue($this->tester->isPunchoutSessionTokenValid($punchoutSessionTransfer->getSessionTokenOrFail()));
    }

    public function testGivenExpiredSessionTokenWhenReadingThenErrorIsReturned(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession([], ['valid_to' => new DateTime('-1 second')])->getSessionTokenOrFail();

        // Act
        $responseTransfer = $this->tester->getFacade()->getPunchoutSessionByToken($this->buildRequest($sessionToken));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
    }

    public function testGivenUnknownSessionTokenWhenReadingThenErrorIsReturned(): void
    {
        // Act
        $responseTransfer = $this->tester->getFacade()->getPunchoutSessionByToken($this->buildRequest(uniqid('unknown_')));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
    }

    public function testGivenSessionTokenOfYvesConnectionWhenReadingThenErrorIsReturnedAndTokenStaysValid(): void
    {
        // Arrange
        $sessionToken = $this->tester->haveStorefrontApiPunchoutSession(['is_api' => false])->getSessionTokenOrFail();

        // Act
        $responseTransfer = $this->tester->getFacade()->getPunchoutSessionByToken($this->buildRequest($sessionToken));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertTrue($this->tester->isPunchoutSessionTokenValid($sessionToken));
    }

    protected function buildRequest(string $sessionToken): PunchoutSessionStartRequestTransfer
    {
        return (new PunchoutSessionStartRequestTransfer())->setSessionToken($sessionToken);
    }
}
