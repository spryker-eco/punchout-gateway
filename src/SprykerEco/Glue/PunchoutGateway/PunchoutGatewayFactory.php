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

class PunchoutGatewayFactory extends AbstractFactory
{
    public function createRestCartsAttributesMapper(): RestCartsAttributesMapperInterface
    {
        return new RestCartsAttributesMapper();
    }
}
