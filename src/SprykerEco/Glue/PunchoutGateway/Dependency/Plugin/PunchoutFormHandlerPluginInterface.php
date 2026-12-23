<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway\Dependency\Plugin;

use Generated\Shared\Transfer\PunchoutFormDataTransfer;
use Generated\Shared\Transfer\QuoteTransfer;

/**
 * Builds the transfer-back form data of one PunchOut protocol for `GET /punchout-cart-transfers/{cartId}`.
 */
interface PunchoutFormHandlerPluginInterface
{
    /**
     * Specification:
     * - Returns `true` when the PunchOut session of the quote uses the protocol of this plugin.
     *
     * @api
     */
    public function isApplicable(QuoteTransfer $quoteTransfer): bool;

    /**
     * Specification:
     * - Builds the form data with the action URL, the form target and the hidden form fields.
     * - Returns `null` when the form data cannot be built.
     *
     * @api
     */
    public function handle(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer;
}
