<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway\Mapper;

use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\RestCartsAttributesTransfer;

class RestCartsAttributesMapper implements RestCartsAttributesMapperInterface
{
    public function mapQuoteTransferToRestCartsAttributesTransfer(
        QuoteTransfer $quoteTransfer,
        RestCartsAttributesTransfer $restCartsAttributesTransfer,
    ): RestCartsAttributesTransfer {
        $punchoutSessionTransfer = $quoteTransfer->getPunchoutSession();

        return $restCartsAttributesTransfer
            ->setIsPunchout($punchoutSessionTransfer !== null)
            ->setPunchoutProtocol($punchoutSessionTransfer?->getConnection()?->getProtocolType());
    }
}
