<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\Channel;

use Generated\Shared\Transfer\PunchoutConnectionTransfer;

interface ConnectionChannelValidatorInterface
{
    public function validateConnectionChannel(PunchoutConnectionTransfer $punchoutConnectionTransfer, ?bool $isApiRequest): ?string;
}
