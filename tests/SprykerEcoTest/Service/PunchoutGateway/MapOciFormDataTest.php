<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Service\PunchoutGateway;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutOciLoginRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionDataTransfer;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @group SprykerEcoTest
 * @group Service
 * @group PunchoutGateway
 * @group MapOciFormDataTest
 */
class MapOciFormDataTest extends Unit
{
    protected const string FORM_TARGET = '_top';

    protected PunchoutGatewayServiceTester $tester;

    public function testGivenOciQuoteWhenMappingFormDataThenOciFieldsAreReturned(): void
    {
        // Arrange
        $quoteTransfer = $this->tester->buildPunchoutQuote(
            (new PunchoutSessionDataTransfer())->setOciLoginRequest(new PunchoutOciLoginRequestTransfer()),
        );

        // Act
        $punchoutFormDataTransfer = $this->tester->getPunchoutGatewayService()->mapOciFormData($quoteTransfer);

        // Assert
        $this->assertSame(PunchoutGatewayServiceTester::ACTION_URL, $punchoutFormDataTransfer->getActionUrl());
        $this->assertSame(PunchoutGatewayServiceTester::SKU, $punchoutFormDataTransfer->getFields()['NEW_ITEM-VENDORMAT[1]']);
        $this->assertArrayNotHasKey(PunchoutGatewayConfig::CXML_FORM_FIELD_NAME, $punchoutFormDataTransfer->getFields());
    }

    public function testGivenOciQuoteWithTargetFieldWhenMappingFormDataThenFormTargetIsSet(): void
    {
        // Arrange
        $quoteTransfer = $this->tester->buildPunchoutQuote(
            (new PunchoutSessionDataTransfer())->setOciLoginRequest(
                (new PunchoutOciLoginRequestTransfer())->setFormData([PunchoutGatewayConfig::FORM_DATA_FIELD_TARGET => static::FORM_TARGET]),
            ),
        );

        // Act
        $punchoutFormDataTransfer = $this->tester->getPunchoutGatewayService()->mapOciFormData($quoteTransfer);

        // Assert
        $this->assertSame(static::FORM_TARGET, $punchoutFormDataTransfer->getFormTarget());
    }
}
