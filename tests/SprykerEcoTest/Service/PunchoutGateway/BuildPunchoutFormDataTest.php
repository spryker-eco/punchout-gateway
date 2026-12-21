<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Service\PunchoutGateway;

use Codeception\Test\Unit;
use CXml\Model\Message\PunchOutOrderMessage;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutCxmlSetupRequestTransfer;
use Generated\Shared\Transfer\PunchoutOciLoginRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionDataTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerEco\Service\PunchoutGateway\PunchoutGatewayServiceInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * @group SprykerEcoTest
 * @group Service
 * @group PunchoutGateway
 * @group PunchoutGatewayService
 * @group BuildPunchoutFormDataTest
 */
class BuildPunchoutFormDataTest extends Unit
{
    use LocatorHelperTrait;

    protected const string ACTION_URL = 'https://buyer.example.com/post';

    protected const string BUYER_COOKIE = 'test-buyer-cookie';

    protected const string SKU = 'SKU-001';

    protected PunchoutGatewayServiceTester $tester;

    public function testGivenCxmlQuoteWhenBuildingFormDataThenCxmlFieldWithPunchOutOrderMessageIsReturned(): void
    {
        // Arrange
        $quoteTransfer = $this->buildQuote(
            (new PunchoutSessionDataTransfer())->setCxmlSetupRequest($this->buildCxmlSetupRequest()),
        );

        // Act
        $punchoutFormDataTransfer = $this->createService()->buildPunchoutFormData($quoteTransfer);

        // Assert
        $this->assertNotNull($punchoutFormDataTransfer);
        $this->assertSame(static::ACTION_URL, $punchoutFormDataTransfer->getActionUrl());
        $this->assertNull($punchoutFormDataTransfer->getFormTarget());
        $this->assertSame([SharedPunchoutGatewayConfig::CXML_FORM_FIELD_NAME], array_keys($punchoutFormDataTransfer->getFields()));

        $cxml = $this->createService()->decodeCxml($punchoutFormDataTransfer->getFields()[SharedPunchoutGatewayConfig::CXML_FORM_FIELD_NAME]);
        $this->assertInstanceOf(PunchOutOrderMessage::class, $cxml->message?->payload);
        $this->assertSame(static::BUYER_COOKIE, $cxml->message->payload->buyerCookie);
    }

    public function testGivenOciQuoteWhenBuildingFormDataThenOciFieldsAreReturned(): void
    {
        // Arrange
        $quoteTransfer = $this->buildQuote(
            (new PunchoutSessionDataTransfer())->setOciLoginRequest(new PunchoutOciLoginRequestTransfer()),
        );

        // Act
        $punchoutFormDataTransfer = $this->createService()->buildPunchoutFormData($quoteTransfer);

        // Assert
        $this->assertNotNull($punchoutFormDataTransfer);
        $this->assertSame(static::ACTION_URL, $punchoutFormDataTransfer->getActionUrl());
        $this->assertSame(static::SKU, $punchoutFormDataTransfer->getFields()['NEW_ITEM-VENDORMAT[1]']);
        $this->assertArrayNotHasKey(SharedPunchoutGatewayConfig::CXML_FORM_FIELD_NAME, $punchoutFormDataTransfer->getFields());
    }

    public function testGivenOciQuoteWithTargetFieldWhenBuildingFormDataThenFormTargetIsSet(): void
    {
        // Arrange
        $quoteTransfer = $this->buildQuote(
            (new PunchoutSessionDataTransfer())->setOciLoginRequest(
                (new PunchoutOciLoginRequestTransfer())->setFormData([SharedPunchoutGatewayConfig::FORM_DATA_FIELD_TARGET => '_top']),
            ),
        );

        // Act
        $punchoutFormDataTransfer = $this->createService()->buildPunchoutFormData($quoteTransfer);

        // Assert
        $this->assertNotNull($punchoutFormDataTransfer);
        $this->assertSame('_top', $punchoutFormDataTransfer->getFormTarget());
    }

    public function testGivenCxmlQuoteWithoutBrowserFormPostUrlWhenBuildingFormDataThenNullIsReturned(): void
    {
        // Arrange
        $quoteTransfer = $this->buildQuote(
            (new PunchoutSessionDataTransfer())->setCxmlSetupRequest($this->buildCxmlSetupRequest()),
        );
        $quoteTransfer->getPunchoutSessionOrFail()->setBrowserFormPostUrl(null);

        // Act
        $punchoutFormDataTransfer = $this->createService()->buildPunchoutFormData($quoteTransfer);

        // Assert
        $this->assertNull($punchoutFormDataTransfer);
    }

    public function testGivenQuoteWithoutPunchoutSessionWhenBuildingFormDataThenNullIsReturned(): void
    {
        // Act
        $punchoutFormDataTransfer = $this->createService()->buildPunchoutFormData(new QuoteTransfer());

        // Assert
        $this->assertNull($punchoutFormDataTransfer);
    }

    public function testGivenQuoteWithUnsupportedProtocolWhenBuildingFormDataThenNullIsReturned(): void
    {
        // Arrange
        $quoteTransfer = $this->buildQuote(new PunchoutSessionDataTransfer());

        // Act
        $punchoutFormDataTransfer = $this->createService()->buildPunchoutFormData($quoteTransfer);

        // Assert
        $this->assertNull($punchoutFormDataTransfer);
    }

    protected function createService(): PunchoutGatewayServiceInterface
    {
        return $this->getLocator()->punchoutGateway()->service();
    }

    protected function buildCxmlSetupRequest(): PunchoutCxmlSetupRequestTransfer
    {
        return (new PunchoutCxmlSetupRequestTransfer())
            ->setFromIdentity('buyer@example.com')
            ->setToIdentity('supplier@example.com');
    }

    protected function buildQuote(PunchoutSessionDataTransfer $punchoutSessionDataTransfer): QuoteTransfer
    {
        $punchoutSessionTransfer = (new PunchoutSessionTransfer())
            ->setBuyerCookie(static::BUYER_COOKIE)
            ->setOperation(SharedPunchoutGatewayConfig::OPERATION_CREATE)
            ->setBrowserFormPostUrl(static::ACTION_URL)
            ->setConnection(new PunchoutConnectionTransfer())
            ->setPunchoutData($punchoutSessionDataTransfer);

        return (new QuoteTransfer())
            ->setCurrency((new CurrencyTransfer())->setCode('EUR')->setFractionDigits(2))
            ->setPunchoutSession($punchoutSessionTransfer)
            ->addItem(
                (new ItemTransfer())
                    ->setSku(static::SKU)
                    ->setName('Test Product')
                    ->setUnitPrice(1000)
                    ->setQuantity(1)
                    ->setGroupKey(static::SKU),
            );
    }
}
