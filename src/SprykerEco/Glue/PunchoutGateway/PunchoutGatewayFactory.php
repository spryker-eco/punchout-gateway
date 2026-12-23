<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway;

use Spryker\Glue\Kernel\AbstractFactory;
use SprykerEco\Glue\PunchoutGateway\Mapper\RestCartsAttributesMapper;
use SprykerEco\Glue\PunchoutGateway\Mapper\RestCartsAttributesMapperInterface;
use SprykerEco\Service\PunchoutGateway\PunchoutGatewayServiceInterface;

class PunchoutGatewayFactory extends AbstractFactory
{
    public function createRestCartsAttributesMapper(): RestCartsAttributesMapperInterface
    {
        return new RestCartsAttributesMapper();
    }

    public function getPunchoutGatewayService(): PunchoutGatewayServiceInterface
    {
        return $this->getProvidedDependency(PunchoutGatewayDependencyProvider::SERVICE_PUNCHOUT_GATEWAY);
    }
}
