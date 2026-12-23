<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Glue\PunchoutGateway;

use ApiPlatform\Metadata\Post;
use Codeception\Actor;
use Spryker\ApiPlatform\State\Processor\AbstractStorefrontProcessor;
use SprykerEco\Service\PunchoutGateway\PunchoutGatewayServiceInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * @method void wantTo($text)
 * @method void execute($callable)
 * @SuppressWarnings(PHPMD)
 */
class PunchoutGatewayGlueTester extends Actor
{
    use _generated\PunchoutGatewayGlueTesterActions;

    protected const string CONTEXT_KEY_REQUEST = 'request';

    public function getPunchoutGatewayService(): PunchoutGatewayServiceInterface
    {
        return $this->getLocator()->punchoutGateway()->service();
    }

    public function processPostRequest(AbstractStorefrontProcessor $storefrontProcessor, Request $request): mixed
    {
        return $storefrontProcessor->process(null, new Post(), [], [static::CONTEXT_KEY_REQUEST => $request]);
    }
}
