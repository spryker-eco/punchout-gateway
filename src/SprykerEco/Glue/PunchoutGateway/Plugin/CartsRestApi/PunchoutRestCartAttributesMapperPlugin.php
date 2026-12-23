<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway\Plugin\CartsRestApi;

use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\RestCartsAttributesTransfer;
use Spryker\Glue\CartsRestApiExtension\Dependency\Plugin\RestCartAttributesMapperPluginInterface;
use Spryker\Glue\Kernel\AbstractPlugin;

/**
 * @method \SprykerEco\Glue\PunchoutGateway\PunchoutGatewayFactory getFactory()
 */
class PunchoutRestCartAttributesMapperPlugin extends AbstractPlugin implements RestCartAttributesMapperPluginInterface
{
    /**
     * {@inheritDoc}
     * - Sets `RestCartsAttributesTransfer.isPunchout` to `true` when `QuoteTransfer.punchoutSession` is set, otherwise to `false`.
     * - Sets `RestCartsAttributesTransfer.punchoutProtocol` to the protocol of the PunchOut connection, or to `null` when the quote has no PunchOut session.
     *
     * @api
     */
    public function mapQuoteTransferToRestCartAttributesTransfer(
        QuoteTransfer $quoteTransfer,
        RestCartsAttributesTransfer $restCartsAttributesTransfer,
    ): RestCartsAttributesTransfer {
        return $this->getFactory()
            ->createRestCartsAttributesMapper()
            ->mapQuoteTransferToRestCartsAttributesTransfer($quoteTransfer, $restCartsAttributesTransfer);
    }
}
