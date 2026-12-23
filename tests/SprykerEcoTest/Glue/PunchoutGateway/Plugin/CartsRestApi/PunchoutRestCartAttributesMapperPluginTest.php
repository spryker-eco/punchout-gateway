<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Glue\PunchoutGateway\Plugin\CartsRestApi;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\RestCartsAttributesTransfer;
use SprykerEco\Glue\PunchoutGateway\Plugin\CartsRestApi\PunchoutRestCartAttributesMapperPlugin;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEcoTest\Glue\PunchoutGateway\PunchoutGatewayGlueTester;

/**
 * @group SprykerEcoTest
 * @group Glue
 * @group PunchoutGateway
 * @group Plugin
 * @group CartsRestApi
 * @group PunchoutRestCartAttributesMapperPluginTest
 */
class PunchoutRestCartAttributesMapperPluginTest extends Unit
{
    protected PunchoutGatewayGlueTester $tester;

    public function testGivenPunchoutQuoteWhenMappingThenCartIsPunchoutWithConnectionProtocol(): void
    {
        // Arrange
        $quoteTransfer = (new QuoteTransfer())->setPunchoutSession(
            (new PunchoutSessionTransfer())->setConnection(
                (new PunchoutConnectionTransfer())->setProtocolType(PunchoutGatewayConfig::PROTOCOL_TYPE_OCI),
            ),
        );

        // Act
        $restCartsAttributesTransfer = (new PunchoutRestCartAttributesMapperPlugin())
            ->mapQuoteTransferToRestCartAttributesTransfer($quoteTransfer, new RestCartsAttributesTransfer());

        // Assert
        $this->assertTrue($restCartsAttributesTransfer->getIsPunchout());
        $this->assertSame(PunchoutGatewayConfig::PROTOCOL_TYPE_OCI, $restCartsAttributesTransfer->getPunchoutProtocol());
    }

    public function testGivenQuoteWithoutPunchoutSessionWhenMappingThenCartIsNotPunchoutAndHasNoProtocol(): void
    {
        // Act
        $restCartsAttributesTransfer = (new PunchoutRestCartAttributesMapperPlugin())
            ->mapQuoteTransferToRestCartAttributesTransfer(new QuoteTransfer(), new RestCartsAttributesTransfer());

        // Assert
        $this->assertFalse($restCartsAttributesTransfer->getIsPunchout());
        $this->assertNull($restCartsAttributesTransfer->getPunchoutProtocol());
    }
}
