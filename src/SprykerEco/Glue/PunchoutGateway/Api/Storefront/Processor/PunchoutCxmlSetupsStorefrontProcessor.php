<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway\Api\Storefront\Processor;

use Generated\Shared\Transfer\PunchoutCxmlSetupRequestTransfer;
use Spryker\ApiPlatform\State\Processor\AbstractStorefrontProcessor;
use SprykerEco\Client\PunchoutGateway\PunchoutGatewayClientInterface;
use SprykerEco\Service\PunchoutGateway\PunchoutGatewayServiceInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class PunchoutCxmlSetupsStorefrontProcessor extends AbstractStorefrontProcessor
{
    protected const string HEADER_CONTENT_TYPE = 'Content-Type';

    protected const string CONTENT_TYPE_XML = 'text/xml';

    public function __construct(
        protected PunchoutGatewayClientInterface $punchoutGatewayClient,
        protected PunchoutGatewayServiceInterface $punchoutGatewayService,
    ) {
    }

    protected function processPost(mixed $data): mixed
    {
        return $this->processPunchoutCxmlSetupRequest($this->getRequest());
    }

    protected function processPunchoutCxmlSetupRequest(Request $request): Response
    {
        $punchoutCxmlSetupRequestTransfer = (new PunchoutCxmlSetupRequestTransfer())
            ->setRawXml($request->getContent())
            ->setHttpHeaders($request->headers->all())
            ->setIsApiRequest(true);

        $punchoutSetupResponseTransfer = $this->punchoutGatewayClient->processPunchoutCxmlSetupRequest($punchoutCxmlSetupRequestTransfer);

        return new Response(
            $this->punchoutGatewayService->buildCxmlSetupResponseXml($punchoutSetupResponseTransfer),
            $punchoutSetupResponseTransfer->getIsSuccess() ? Response::HTTP_OK : PunchoutGatewayConfig::HTTP_ERROR_CODE_UNAUTHORIZED,
            [static::HEADER_CONTENT_TYPE => static::CONTENT_TYPE_XML],
        );
    }
}
