<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway\Api\Storefront\Processor;

use Generated\Shared\Transfer\PunchoutOciLoginRequestTransfer;
use Spryker\ApiPlatform\State\Processor\AbstractStorefrontProcessor;
use SprykerEco\Client\PunchoutGateway\PunchoutGatewayClientInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class PunchoutOciLoginsStorefrontProcessor extends AbstractStorefrontProcessor
{
    public function __construct(protected PunchoutGatewayClientInterface $punchoutGatewayClient)
    {
    }

    protected function processPost(mixed $data): mixed
    {
        return $this->processPunchoutOciLoginRequest($this->getRequest());
    }

    protected function processPunchoutOciLoginRequest(Request $request): Response
    {
        $punchoutOciLoginRequestTransfer = (new PunchoutOciLoginRequestTransfer())
            ->setFormMethod($request->getMethod())
            ->setFormData($request->request->all())
            ->setRequestUrl($request->getPathInfo())
            ->setIsApiRequest(true);

        $punchoutSessionStartResponseTransfer = $this->punchoutGatewayClient->processPunchoutOciStartRequest($punchoutOciLoginRequestTransfer);
        $redirectUrl = $punchoutSessionStartResponseTransfer->getRedirectUrl();

        if (!$punchoutSessionStartResponseTransfer->getIsSuccess() || !$redirectUrl) {
            return new Response('', PunchoutGatewayConfig::HTTP_ERROR_CODE_UNAUTHORIZED);
        }

        return new RedirectResponse($redirectUrl);
    }
}
