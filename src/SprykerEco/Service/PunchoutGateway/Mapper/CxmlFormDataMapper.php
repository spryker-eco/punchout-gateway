<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Service\PunchoutGateway\Mapper;

use Generated\Shared\Transfer\PunchoutFormDataTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

class CxmlFormDataMapper implements CxmlFormDataMapperInterface
{
    public function __construct(protected CxmlPunchoutOrderMessageMapperInterface $cxmlPunchoutOrderMessageMapper)
    {
    }

    public function mapCxmlFormData(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer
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
