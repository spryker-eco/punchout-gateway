<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Service\PunchoutGateway;

use Codeception\Actor;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutSessionDataTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerEco\Service\PunchoutGateway\PunchoutGatewayServiceInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @method void wantTo($text)
 * @method void execute($callable)
 * @SuppressWarnings(PHPMD)
 */
class PunchoutGatewayServiceTester extends Actor
{
    use _generated\PunchoutGatewayServiceTesterActions;

    public const string ACTION_URL = 'https://buyer.example.com/post';

    public const string BUYER_COOKIE = 'test-buyer-cookie';

    public const string SKU = 'SKU-001';

    public function getPunchoutGatewayService(): PunchoutGatewayServiceInterface
    {
        return $this->getLocator()->punchoutGateway()->service();
    }

    public function buildPunchoutQuote(PunchoutSessionDataTransfer $punchoutSessionDataTransfer): QuoteTransfer
    {
        $punchoutSessionTransfer = (new PunchoutSessionTransfer())
            ->setBuyerCookie(static::BUYER_COOKIE)
            ->setOperation(PunchoutGatewayConfig::OPERATION_CREATE)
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
