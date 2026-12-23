<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway\Plugin\PunchoutGateway;

use Generated\Shared\Transfer\PunchoutFormDataTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Glue\Kernel\AbstractPlugin;
use SprykerEco\Glue\PunchoutGateway\Dependency\Plugin\PunchoutFormHandlerPluginInterface;

/**
 * @method \SprykerEco\Glue\PunchoutGateway\PunchoutGatewayFactory getFactory()
 */
class DefaultCxmlPunchoutFormHandlerPlugin extends AbstractPlugin implements PunchoutFormHandlerPluginInterface
{
    /**
     * {@inheritDoc}
     * - Returns `true` when `QuoteTransfer.punchoutSession.punchoutData` has a cXML setup request.
     *
     * @api
     */
    public function isApplicable(QuoteTransfer $quoteTransfer): bool
    {
        return $quoteTransfer->getPunchoutSession()
            ?->getPunchoutData()
            ?->getCxmlSetupRequest() !== null;
    }

    /**
     * {@inheritDoc}
     * - Builds the cXML form data with `PunchoutGatewayService::mapCxmlFormData()`.
     *
     * @api
     */
    public function handle(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer
    {
        return $this->getFactory()
            ->getPunchoutGatewayService()
            ->mapCxmlFormData($quoteTransfer);
    }
}
