<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway;

use Spryker\Glue\Kernel\AbstractBundleDependencyProvider;
use Spryker\Glue\Kernel\Container;
use SprykerEco\Glue\PunchoutGateway\Plugin\PunchoutGateway\DefaultCxmlPunchoutFormHandlerPlugin;
use SprykerEco\Glue\PunchoutGateway\Plugin\PunchoutGateway\DefaultOciPunchoutFormHandlerPlugin;

/**
 * @method \SprykerEco\Glue\PunchoutGateway\PunchoutGatewayConfig getConfig()
 */
class PunchoutGatewayDependencyProvider extends AbstractBundleDependencyProvider
{
    public const string SERVICE_PUNCHOUT_GATEWAY = 'SERVICE_PUNCHOUT_GATEWAY';

    public function provideDependencies(Container $container): Container
    {
        $container = parent::provideDependencies($container);
        $container = $this->addPunchoutGatewayService($container);

        return $container;
    }

    protected function addPunchoutGatewayService(Container $container): Container
    {
        $container->set(static::SERVICE_PUNCHOUT_GATEWAY, function (Container $container) {
            return $container->getLocator()->punchoutGateway()->service();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\SprykerEco\Glue\PunchoutGateway\Dependency\Plugin\PunchoutFormHandlerPluginInterface>
     */
    protected function getPunchoutFormHandlerPlugins(): array
    {
        return [
            new DefaultCxmlPunchoutFormHandlerPlugin(),
            new DefaultOciPunchoutFormHandlerPlugin(),
        ];
    }
}
