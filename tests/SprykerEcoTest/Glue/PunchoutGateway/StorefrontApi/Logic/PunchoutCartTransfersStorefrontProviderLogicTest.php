<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Glue\PunchoutGateway\StorefrontApi\Logic;

use Generated\Api\Storefront\PunchoutCartTransfersStorefrontResource;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\QuoteResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Client\CartsRestApi\CartsRestApiClientInterface;
use SprykerEco\Glue\PunchoutGateway\Api\Storefront\Provider\PunchoutCartTransfersStorefrontProvider;
use SprykerEco\Glue\PunchoutGateway\PunchoutGatewayConfig as GluePunchoutGatewayConfig;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEcoTest\Glue\PunchoutGateway\StorefrontApi\PunchoutGatewayApiPlatformTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * @group SprykerEcoTest
 * @group Glue
 * @group PunchoutGateway
 * @group StorefrontApi
 * @group Logic
 * @group PunchoutCartTransfersStorefrontProviderLogicTest
 */
class PunchoutCartTransfersStorefrontProviderLogicTest extends StorefrontApiTestCase
{
    protected const string CART_ID = '8ef901fe-fe47-5569-9668-2db890dbee6d';

    protected const string CUSTOMER_REFERENCE = 'DE--punchout-1';

    protected const string OTHER_CUSTOMER_REFERENCE = 'DE--punchout-2';

    protected const string URI_VARIABLE_CART_ID = 'cartId';

    protected PunchoutGatewayApiPlatformTester $tester;

    public function testGivenCxmlCartWhenProvidingThenFormDataHasCxmlFieldAndActionUrl(): void
    {
        // Arrange
        $this->stubCartsRestApiClient($this->tester->buildCxmlPunchoutQuote(static::CART_ID, static::CUSTOMER_REFERENCE));

        // Act
        $resource = $this->provideCartTransfer();

        // Assert
        $this->assertSame(static::CART_ID, $resource->cartId);
        $this->assertSame(PunchoutGatewayApiPlatformTester::ACTION_URL, $resource->actionUrl);
        $this->assertSame([PunchoutGatewayConfig::CXML_FORM_FIELD_NAME], array_keys($resource->fields));
    }

    public function testGivenOciCartWhenProvidingThenFormDataHasOciFieldsAndFormTarget(): void
    {
        // Arrange
        $this->stubCartsRestApiClient($this->tester->buildOciPunchoutQuote(static::CART_ID, static::CUSTOMER_REFERENCE));

        // Act
        $resource = $this->provideCartTransfer();

        // Assert
        $this->assertSame(PunchoutGatewayApiPlatformTester::ACTION_URL, $resource->actionUrl);
        $this->assertSame(PunchoutGatewayApiPlatformTester::FORM_TARGET, $resource->formTarget);
        $this->assertNotEmpty($resource->fields);
        $this->assertArrayNotHasKey(PunchoutGatewayConfig::CXML_FORM_FIELD_NAME, $resource->fields);
    }

    public function testGivenUnknownCartWhenProvidingThenNotFoundWithCode4802IsThrown(): void
    {
        // Arrange
        $this->stubCartsRestApiClientResponse((new QuoteResponseTransfer())->setIsSuccessful(false));

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithCode(
            Response::HTTP_NOT_FOUND,
            GluePunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_CART_NOT_FOUND,
            fn () => $this->provideCartTransfer(),
        );
    }

    public function testGivenCartOfAnotherCustomerWhenProvidingThenNotFoundWithCode4802IsThrown(): void
    {
        // Arrange
        $this->stubCartsRestApiClient($this->tester->buildCxmlPunchoutQuote(static::CART_ID, static::OTHER_CUSTOMER_REFERENCE));

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithCode(
            Response::HTTP_NOT_FOUND,
            GluePunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_CART_NOT_FOUND,
            fn () => $this->provideCartTransfer(),
        );
    }

    public function testGivenCartWithoutPunchoutSessionWhenProvidingThenUnprocessableWithCode4803IsThrown(): void
    {
        // Arrange
        $this->stubCartsRestApiClient($this->tester->buildQuote(static::CART_ID, static::CUSTOMER_REFERENCE));

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithCode(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            GluePunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_CART_NOT_TRANSFERABLE,
            fn () => $this->provideCartTransfer(),
        );
    }

    public function testGivenCartWithUnsupportedProtocolWhenProvidingThenUnprocessableWithCode4803IsThrown(): void
    {
        // Arrange
        $this->stubCartsRestApiClient($this->tester->buildPunchoutQuoteWithoutProtocolData(static::CART_ID, static::CUSTOMER_REFERENCE));

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithCode(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            GluePunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_CART_NOT_TRANSFERABLE,
            fn () => $this->provideCartTransfer(),
        );
    }

    protected function provideCartTransfer(): PunchoutCartTransfersStorefrontResource
    {
        return $this->tester->getProvider(PunchoutCartTransfersStorefrontProvider::class)->provide(
            $this->tester->getGetOperation(PunchoutCartTransfersStorefrontResource::class),
            [static::URI_VARIABLE_CART_ID => static::CART_ID],
            $this->tester->getAuthenticatedContext(
                $this->tester->haveCustomerTransfer([CustomerTransfer::CUSTOMER_REFERENCE => static::CUSTOMER_REFERENCE]),
            ),
        );
    }

    protected function stubCartsRestApiClient(QuoteTransfer $quoteTransfer): void
    {
        $this->stubCartsRestApiClientResponse(
            (new QuoteResponseTransfer())->setIsSuccessful(true)->setQuoteTransfer($quoteTransfer),
        );
    }

    protected function stubCartsRestApiClientResponse(QuoteResponseTransfer $quoteResponseTransfer): void
    {
        $this->tester->setService(
            CartsRestApiClientInterface::class,
            $this->tester->createClientStub(CartsRestApiClientInterface::class, [
                'findQuoteByUuid' => $quoteResponseTransfer,
            ]),
        );
    }
}
