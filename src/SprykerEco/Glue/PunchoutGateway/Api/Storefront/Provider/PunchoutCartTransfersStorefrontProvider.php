<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway\Api\Storefront\Provider;

use Generated\Api\Storefront\PunchoutCartTransfersStorefrontResource;
use Generated\Shared\Transfer\PunchoutFormDataTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\ApiPlatform\Exception\GlueApiException;
use Spryker\ApiPlatform\State\Provider\AbstractStorefrontProvider;
use Spryker\Client\CartsRestApi\CartsRestApiClientInterface;
use SprykerEco\Glue\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Service\PunchoutGateway\PunchoutGatewayServiceInterface;
use Symfony\Component\HttpFoundation\Response;

class PunchoutCartTransfersStorefrontProvider extends AbstractStorefrontProvider
{
    protected const string URI_VARIABLE_CART_ID = 'cartId';

    public function __construct(
        protected CartsRestApiClientInterface $cartsRestApiClient,
        protected PunchoutGatewayServiceInterface $punchoutGatewayService,
    ) {
    }

    /**
     * @throws \Spryker\ApiPlatform\Exception\GlueApiException
     */
    protected function provideItem(): ?object
    {
        $cartId = (string)$this->getUriVariable(static::URI_VARIABLE_CART_ID);
        $quoteTransfer = $this->findCustomerQuote($cartId);

        if ($quoteTransfer === null) {
            throw new GlueApiException(
                Response::HTTP_NOT_FOUND,
                PunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_CART_NOT_FOUND,
                PunchoutGatewayConfig::RESPONSE_DETAIL_PUNCHOUT_CART_NOT_FOUND,
            );
        }

        $punchoutFormDataTransfer = $this->punchoutGatewayService->buildPunchoutFormData($quoteTransfer);

        if ($punchoutFormDataTransfer === null) {
            throw new GlueApiException(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                PunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_CART_NOT_TRANSFERABLE,
                PunchoutGatewayConfig::RESPONSE_DETAIL_PUNCHOUT_CART_NOT_TRANSFERABLE,
            );
        }

        return $this->mapPunchoutFormDataTransferToResource($cartId, $punchoutFormDataTransfer);
    }

    protected function findCustomerQuote(string $cartId): ?QuoteTransfer
    {
        $customerReference = $this->getCustomerReference();

        $quoteResponseTransfer = $this->cartsRestApiClient->findQuoteByUuid(
            (new QuoteTransfer())
                ->setUuid($cartId)
                ->setCustomerReference($customerReference)
                ->setCustomer($this->getCustomer()),
        );

        $quoteTransfer = $quoteResponseTransfer->getQuoteTransfer();

        if (!$quoteResponseTransfer->getIsSuccessful() || $quoteTransfer === null) {
            return null;
        }

        if ($quoteTransfer->getCustomerReference() !== $customerReference) {
            return null;
        }

        return $quoteTransfer;
    }

    protected function mapPunchoutFormDataTransferToResource(
        string $cartId,
        PunchoutFormDataTransfer $punchoutFormDataTransfer,
    ): PunchoutCartTransfersStorefrontResource {
        $punchoutCartTransfersStorefrontResource = new PunchoutCartTransfersStorefrontResource();
        $punchoutCartTransfersStorefrontResource->cartId = $cartId;
        $punchoutCartTransfersStorefrontResource->actionUrl = $punchoutFormDataTransfer->getActionUrl();
        $punchoutCartTransfersStorefrontResource->formTarget = $punchoutFormDataTransfer->getFormTarget();
        $punchoutCartTransfersStorefrontResource->fields = $punchoutFormDataTransfer->getFields();

        return $punchoutCartTransfersStorefrontResource;
    }
}
