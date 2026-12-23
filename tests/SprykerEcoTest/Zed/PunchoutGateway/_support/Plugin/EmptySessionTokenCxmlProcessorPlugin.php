<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Plugin;

use Generated\Shared\Transfer\PunchoutCxmlSetupRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\PunchoutSetupResponseTransfer;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\PunchoutGateway\DefaultCxmlProcessorPlugin;

class EmptySessionTokenCxmlProcessorPlugin extends DefaultCxmlProcessorPlugin
{
    protected const string SESSION_PARAMETER_PATTERN = '#(%s=)[^&]*#';

    public function expandResponse(
        PunchoutSessionTransfer $punchoutSessionTransfer,
        PunchoutSetupResponseTransfer $responseTransfer,
        PunchoutCxmlSetupRequestTransfer $punchoutCxmlSetupRequestTransfer,
    ): PunchoutSetupResponseTransfer {
        $responseTransfer = parent::expandResponse($punchoutSessionTransfer, $responseTransfer, $punchoutCxmlSetupRequestTransfer);

        return $responseTransfer->setStartPageUrl((string)preg_replace(
            sprintf(static::SESSION_PARAMETER_PATTERN, PunchoutGatewayConfig::FRONTEND_START_URL_SESSION_PARAMETER),
            '$1',
            (string)$responseTransfer->getStartPageUrl(),
        ));
    }
}
