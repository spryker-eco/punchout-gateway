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
use SprykerEco\Zed\PunchoutGateway\Persistence\PunchoutGatewayRepositoryInterface;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig;

class StartUrlResolver implements StartUrlResolverInterface
{
    public function __construct(
        protected PunchoutGatewayRepositoryInterface $repository,
        protected PunchoutGatewayConfig $config,
    ) {
    }

    public function resolveCxmlStartPageUrl(PunchoutSessionTransfer $punchoutSessionTransfer): string
    {
        $sessionToken = (string)$punchoutSessionTransfer->getSessionToken();
        $punchoutConnectionTransfer = $this->findConnection($punchoutSessionTransfer);

        if ($punchoutConnectionTransfer !== null && $punchoutConnectionTransfer->getIsApi()) {
            return $this->buildFrontendStartUrl($punchoutConnectionTransfer, $sessionToken);
        }

        return sprintf(SharedPunchoutGatewayConfig::CXML_SESSION_START_URL, $sessionToken);
    }

    public function resolveOciRedirectUrl(PunchoutSessionTransfer $punchoutSessionTransfer, PunchoutConnectionTransfer $punchoutConnectionTransfer): string
    {
        if ($punchoutConnectionTransfer->getIsApi()) {
            return $this->buildFrontendStartUrl($punchoutConnectionTransfer, (string)$punchoutSessionTransfer->getSessionToken());
        }

        return $this->config->getOciDefaultStartUrl();
    }

    protected function findConnection(PunchoutSessionTransfer $punchoutSessionTransfer): ?PunchoutConnectionTransfer
    {
        if ($punchoutSessionTransfer->getConnection() !== null) {
            return $punchoutSessionTransfer->getConnection();
        }

        if (!$punchoutSessionTransfer->getIdPunchoutConnection()) {
            return null;
        }

        return $this->repository->findPunchoutConnectionById($punchoutSessionTransfer->getIdPunchoutConnection());
    }

    protected function buildFrontendStartUrl(PunchoutConnectionTransfer $punchoutConnectionTransfer, string $sessionToken): string
    {
        $frontendStartUrl = (string)$punchoutConnectionTransfer->getFrontendStartUrl();
        $separator = str_contains($frontendStartUrl, '?') ? '&' : '?';

        return $frontendStartUrl . $separator . http_build_query([
            SharedPunchoutGatewayConfig::FRONTEND_START_URL_SESSION_PARAMETER => $sessionToken,
        ]);
    }
}
