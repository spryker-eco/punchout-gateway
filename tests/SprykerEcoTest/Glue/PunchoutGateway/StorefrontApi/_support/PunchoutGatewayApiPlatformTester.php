<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Glue\PunchoutGateway\StorefrontApi;

use Codeception\Actor;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutCxmlSetupRequestTransfer;
use Generated\Shared\Transfer\PunchoutOciLoginRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionDataTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use PHPUnit\Framework\Assert;
use Spryker\ApiPlatform\Exception\GlueApiException;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @method void wantTo($text)
 * @method void execute($callable)
 * @SuppressWarnings(PHPMD)
 */
class PunchoutGatewayApiPlatformTester extends Actor
{
    use _generated\PunchoutGatewayApiPlatformTesterActions;

    public const string ACTION_URL = 'https://eprocurement.example.com/punchout/return';

    public const string FORM_TARGET = '_top';

    protected const string CURRENCY_CODE = 'EUR';

    protected const int CURRENCY_FRACTION_DIGITS = 2;

    protected const string BUYER_COOKIE = 'buyer-cookie';

    protected const string FROM_IDENTITY = 'buyer@example.com';

    protected const string TO_IDENTITY = 'supplier@example.com';

    protected const string SKU = 'SKU-001';

    protected const string ITEM_NAME = 'Test Product';

    protected const int UNIT_PRICE = 1000;

    protected const int QUANTITY = 1;

    public function buildCxmlPunchoutQuote(string $cartId, string $customerReference): QuoteTransfer
    {
        return $this->buildPunchoutQuote(
            $cartId,
            $customerReference,
            PunchoutGatewayConfig::PROTOCOL_TYPE_CXML,
            (new PunchoutSessionDataTransfer())->setCxmlSetupRequest(
                (new PunchoutCxmlSetupRequestTransfer())
                    ->setFromIdentity(static::FROM_IDENTITY)
                    ->setToIdentity(static::TO_IDENTITY),
            ),
        );
    }

    public function buildOciPunchoutQuote(string $cartId, string $customerReference): QuoteTransfer
    {
        return $this->buildPunchoutQuote(
            $cartId,
            $customerReference,
            PunchoutGatewayConfig::PROTOCOL_TYPE_OCI,
            (new PunchoutSessionDataTransfer())->setOciLoginRequest(
                (new PunchoutOciLoginRequestTransfer())->setFormData([
                    PunchoutGatewayConfig::FORM_DATA_FIELD_TARGET => static::FORM_TARGET,
                ]),
            ),
        );
    }

    public function buildPunchoutQuoteWithoutProtocolData(string $cartId, string $customerReference): QuoteTransfer
    {
        return $this->buildPunchoutQuote(
            $cartId,
            $customerReference,
            PunchoutGatewayConfig::PROTOCOL_TYPE_CXML,
            new PunchoutSessionDataTransfer(),
        );
    }

    public function buildQuote(string $cartId, string $customerReference): QuoteTransfer
    {
        return (new QuoteTransfer())
            ->setUuid($cartId)
            ->setCustomerReference($customerReference)
            ->setCurrency((new CurrencyTransfer())->setCode(static::CURRENCY_CODE)->setFractionDigits(static::CURRENCY_FRACTION_DIGITS))
            ->addItem(
                (new ItemTransfer())
                    ->setSku(static::SKU)
                    ->setName(static::ITEM_NAME)
                    ->setUnitPrice(static::UNIT_PRICE)
                    ->setQuantity(static::QUANTITY)
                    ->setGroupKey(static::SKU),
            );
    }

    public function assertThrowsGlueApiExceptionWithCode(int $expectedStatusCode, string $expectedErrorCode, callable $act): void
    {
        try {
            $act();
        } catch (GlueApiException $glueApiException) {
            Assert::assertSame($expectedStatusCode, $glueApiException->getStatusCode());
            Assert::assertSame($expectedErrorCode, $glueApiException->getErrorCode());

            return;
        }

        Assert::fail(sprintf('Expected a %s with code %s, but no exception was thrown.', GlueApiException::class, $expectedErrorCode));
    }

    protected function buildPunchoutQuote(
        string $cartId,
        string $customerReference,
        string $protocolType,
        PunchoutSessionDataTransfer $punchoutSessionDataTransfer,
    ): QuoteTransfer {
        return $this->buildQuote($cartId, $customerReference)->setPunchoutSession(
            (new PunchoutSessionTransfer())
                ->setBuyerCookie(static::BUYER_COOKIE)
                ->setOperation(PunchoutGatewayConfig::OPERATION_CREATE)
                ->setBrowserFormPostUrl(static::ACTION_URL)
                ->setConnection((new PunchoutConnectionTransfer())->setProtocolType($protocolType))
                ->setPunchoutData($punchoutSessionDataTransfer),
        );
    }
}
