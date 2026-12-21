<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\Session;

use Generated\Shared\Transfer\PunchoutSessionTransfer;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig;

class SessionTokenGenerator implements SessionTokenGeneratorInterface
{
    protected const string TIMESTAMP_FORMAT = 'c';

    public function __construct(protected PunchoutGatewayConfig $config)
    {
    }

    public function addSessionToken(PunchoutSessionTransfer $punchoutSessionTransfer, bool $isApiConnection): PunchoutSessionTransfer
    {
        $punchoutSessionTransfer->setSessionToken($this->generateSessionToken());
        $punchoutSessionTransfer->setValidTo(date(static::TIMESTAMP_FORMAT, time() + $this->getSessionTokenValidityInSeconds($isApiConnection)));

        return $punchoutSessionTransfer;
    }

    protected function generateSessionToken(): string
    {
        $tokenLength = max(1, $this->config->getSessionTokenLength());

        return substr(bin2hex(random_bytes((int)ceil($tokenLength / 2))), 0, $tokenLength);
    }

    protected function getSessionTokenValidityInSeconds(bool $isApiConnection): int
    {
        if ($isApiConnection) {
            return $this->config->getStorefrontApiSessionTokenValidityInSeconds();
        }

        return $this->config->getSessionTokenValidityInSeconds();
    }
}
