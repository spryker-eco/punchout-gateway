<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Service\PunchoutGateway;

use ArrayObject;
use Codeception\Test\Unit;
use CXml\Model\Message\PunchOutOrderMessage;
use Generated\Shared\Transfer\PunchoutCxmlSetupRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionDataTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @group SprykerEcoTest
 * @group Service
 * @group PunchoutGateway
 * @group MapCxmlFormDataTest
 */
class MapCxmlFormDataTest extends Unit
{
    protected PunchoutGatewayServiceTester $tester;

    public function testGivenCxmlQuoteWhenMappingFormDataThenCxmlFieldWithPunchOutOrderMessageIsReturned(): void
    {
        // Arrange
        $quoteTransfer = $this->buildCxmlQuote();

        // Act
        $punchoutFormDataTransfer = $this->tester->getPunchoutGatewayService()->mapCxmlFormData($quoteTransfer);

        // Assert
        $this->assertSame(PunchoutGatewayServiceTester::ACTION_URL, $punchoutFormDataTransfer->getActionUrl());
        $this->assertNull($punchoutFormDataTransfer->getFormTarget());
        $this->assertSame([PunchoutGatewayConfig::CXML_FORM_FIELD_NAME], array_keys($punchoutFormDataTransfer->getFields()));

        $cxml = $this->tester->getPunchoutGatewayService()->decodeCxml($punchoutFormDataTransfer->getFields()[PunchoutGatewayConfig::CXML_FORM_FIELD_NAME]);
        $this->assertInstanceOf(PunchOutOrderMessage::class, $cxml->message?->payload);
        $this->assertSame(PunchoutGatewayServiceTester::BUYER_COOKIE, $cxml->message->payload->buyerCookie);
    }

    public function testGivenCxmlQuoteWithoutBrowserFormPostUrlWhenMappingFormDataThenNullIsReturned(): void
    {
        // Arrange
        $quoteTransfer = $this->buildCxmlQuote();
        $quoteTransfer->getPunchoutSessionOrFail()->setBrowserFormPostUrl(null);

        // Act
        $punchoutFormDataTransfer = $this->tester->getPunchoutGatewayService()->mapCxmlFormData($quoteTransfer);

        // Assert
        $this->assertNull($punchoutFormDataTransfer);
    }

    public function testGivenCxmlQuoteWithoutItemsWhenMappingFormDataThenNullIsReturned(): void
    {
        // Arrange
        $quoteTransfer = $this->buildCxmlQuote()->setItems(new ArrayObject());

        // Act
        $punchoutFormDataTransfer = $this->tester->getPunchoutGatewayService()->mapCxmlFormData($quoteTransfer);

        // Assert
        $this->assertNull($punchoutFormDataTransfer);
    }

    protected function buildCxmlQuote(): QuoteTransfer
    {
        return $this->tester->buildPunchoutQuote(
            (new PunchoutSessionDataTransfer())->setCxmlSetupRequest(
                (new PunchoutCxmlSetupRequestTransfer())
                    ->setFromIdentity('buyer@example.com')
                    ->setToIdentity('supplier@example.com'),
            ),
        );
    }
}
