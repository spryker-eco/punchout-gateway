<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Service\PunchoutGateway\Builder;

use Generated\Shared\Transfer\PunchoutFormDataTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerEco\Service\PunchoutGateway\Mapper\CxmlPunchoutOrderMessageMapperInterface;
use SprykerEco\Service\PunchoutGateway\Mapper\OciFormDataMapperInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

class PunchoutFormDataBuilder implements PunchoutFormDataBuilderInterface
{
    public function __construct(
        protected CxmlPunchoutOrderMessageMapperInterface $cxmlPunchoutOrderMessageMapper,
        protected OciFormDataMapperInterface $ociFormDataMapper,
    ) {
    }

    public function buildPunchoutFormData(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer
    {
        $punchoutSessionDataTransfer = $quoteTransfer->getPunchoutSession()?->getPunchoutData();

        if ($punchoutSessionDataTransfer?->getCxmlSetupRequest() !== null) {
            return $this->buildCxmlFormData($quoteTransfer);
        }

        if ($punchoutSessionDataTransfer?->getOciLoginRequest() !== null) {
            return $this->ociFormDataMapper->mapOciFormData($quoteTransfer);
        }

        return null;
    }

    protected function buildCxmlFormData(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer
    {
        $actionUrl = $quoteTransfer->getPunchoutSession()?->getBrowserFormPostUrl();

        if (!$actionUrl) {
            return null;
        }

        $cxmlPayload = $this->cxmlPunchoutOrderMessageMapper->mapQuoteToCxml($quoteTransfer);

        if (!$cxmlPayload) {
            return null;
        }

        return (new PunchoutFormDataTransfer())
            ->setActionUrl($actionUrl)
            ->addField(PunchoutGatewayConfig::CXML_FORM_FIELD_NAME, $cxmlPayload);
    }
}
