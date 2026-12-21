<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\StartUrl;

use Generated\Shared\Transfer\PunchoutConnectionTransfer;

class StartUrlValidator implements StartUrlValidatorInterface
{
    /**
     * @var list<string>
     */
    protected const array QUERY_SEPARATORS = ['?', '&'];

    public function isFrontendStartUrl(PunchoutConnectionTransfer $punchoutConnectionTransfer, ?string $startUrl): bool
    {
        $frontendStartUrl = (string)$punchoutConnectionTransfer->getFrontendStartUrl();

        if ($frontendStartUrl === '' || $startUrl === null) {
            return false;
        }

        foreach (static::QUERY_SEPARATORS as $querySeparator) {
            if (str_starts_with($startUrl, $frontendStartUrl . $querySeparator)) {
                return true;
            }
        }

        return false;
    }
}
