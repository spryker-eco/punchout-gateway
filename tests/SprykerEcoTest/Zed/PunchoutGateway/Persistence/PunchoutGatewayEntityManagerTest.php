<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Persistence;

use Codeception\Test\Unit;
use DateTime;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use SprykerEco\Zed\PunchoutGateway\Persistence\PunchoutGatewayEntityManager;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayPersistenceTester;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Persistence
 * @group PunchoutGatewayEntityManagerTest
 */
class PunchoutGatewayEntityManagerTest extends Unit
{
    protected PunchoutGatewayPersistenceTester $tester;

    public function testGivenValidSessionTokenWhenExpiringTwiceThenOnlyTheFirstCallUpdatesTheSession(): void
    {
        // Arrange
        $sessionToken = $this->haveSessionToken(new DateTime('+60 seconds'));
        $entityManager = new PunchoutGatewayEntityManager();

        // Act
        $firstAffectedRows = $entityManager->updatePunchoutSessionTokenAsExpired($sessionToken);
        $secondAffectedRows = $entityManager->updatePunchoutSessionTokenAsExpired($sessionToken);

        // Assert
        $this->assertSame(1, $firstAffectedRows);
        $this->assertSame(0, $secondAffectedRows);
    }

    public function testGivenExpiredSessionTokenWhenExpiringThenNoSessionIsUpdated(): void
    {
        // Arrange
        $sessionToken = $this->haveSessionToken(new DateTime('-1 second'));

        // Act
        $affectedRows = (new PunchoutGatewayEntityManager())->updatePunchoutSessionTokenAsExpired($sessionToken);

        // Assert
        $this->assertSame(0, $affectedRows);
    }

    protected function haveSessionToken(DateTime $validTo): string
    {
        $storeTransfer = $this->tester->haveStore([StoreTransfer::NAME => 'DE']);
        $connectionTransfer = $this->tester->havePunchoutConnection(['fk_store' => $storeTransfer->getIdStoreOrFail()]);
        $quoteTransfer = $this->tester->havePersistentQuote([QuoteTransfer::STORE => $storeTransfer, QuoteTransfer::CUSTOMER => $this->tester->haveCustomer()]);

        return $this->tester->havePunchoutSession([
            'fk_quote' => $quoteTransfer->getIdQuoteOrFail(),
            'fk_punchout_connection' => $connectionTransfer->getIdPunchoutConnectionOrFail(),
            'valid_to' => $validTo,
        ])->getSessionTokenOrFail();
    }
}
