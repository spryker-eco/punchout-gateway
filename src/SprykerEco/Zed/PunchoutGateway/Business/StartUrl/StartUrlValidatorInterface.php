<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\StartUrl;

use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;

interface StartUrlValidatorInterface
{
    public function isFrontendStartUrl(
        PunchoutConnectionTransfer $punchoutConnectionTransfer,
        PunchoutSessionTransfer $punchoutSessionTransfer,
        ?string $startUrl,
    ): bool;
}
