<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\StartUrl;

use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;

class StartUrlValidator implements StartUrlValidatorInterface
{
    /**
     * @var list<string>
     */
    protected const array QUERY_SEPARATORS = ['?', '&'];

    public function isFrontendStartUrl(
        PunchoutConnectionTransfer $punchoutConnectionTransfer,
        PunchoutSessionTransfer $punchoutSessionTransfer,
        ?string $startUrl,
    ): bool {
        $sessionToken = (string)$punchoutSessionTransfer->getSessionToken();

        if ($sessionToken === '' || $startUrl === null || !$this->hasFrontendStartUrlPrefix($punchoutConnectionTransfer, $startUrl)) {
            return false;
        }

        return $this->findSessionParameter($startUrl) === $sessionToken;
    }

    protected function hasFrontendStartUrlPrefix(PunchoutConnectionTransfer $punchoutConnectionTransfer, string $startUrl): bool
    {
        $frontendStartUrl = (string)$punchoutConnectionTransfer->getFrontendStartUrl();

        if ($frontendStartUrl === '') {
            return false;
        }

        foreach (static::QUERY_SEPARATORS as $querySeparator) {
            if (str_starts_with($startUrl, $frontendStartUrl . $querySeparator)) {
                return true;
            }
        }

        return false;
    }

    protected function findSessionParameter(string $startUrl): ?string
    {
        parse_str((string)parse_url($startUrl, PHP_URL_QUERY), $query);
        $sessionParameter = $query[SharedPunchoutGatewayConfig::FRONTEND_START_URL_SESSION_PARAMETER] ?? null;

        return is_string($sessionParameter) ? $sessionParameter : null;
    }
}
