<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\Channel;

use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

class ConnectionChannelValidator implements ConnectionChannelValidatorInterface
{
    public function validateConnectionChannel(PunchoutConnectionTransfer $punchoutConnectionTransfer, ?bool $isApiRequest): ?string
    {
        $isApiConnection = (bool)$punchoutConnectionTransfer->getIsApi();

        if ($isApiConnection !== (bool)$isApiRequest) {
            return PunchoutGatewayConfig::ERROR_CONNECTION_CHANNEL_MISMATCH;
        }

        if ($isApiConnection && !$punchoutConnectionTransfer->getFrontendStartUrl()) {
            return PunchoutGatewayConfig::ERROR_FRONTEND_START_URL_MISSING;
        }

        return null;
    }
}
