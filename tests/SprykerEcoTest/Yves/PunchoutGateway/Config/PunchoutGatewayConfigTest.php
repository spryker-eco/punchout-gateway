<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Yves\PunchoutGateway\Config;

use Codeception\Test\Unit;
use SprykerEco\Yves\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @group SprykerEcoTest
 * @group Yves
 * @group PunchoutGateway
 * @group Config
 * @group PunchoutGatewayConfigTest
 */
class PunchoutGatewayConfigTest extends Unit
{
    protected const string KEY_ENABLE_LOGGING = 'integrations:punchout:logging:enable_logging';

    public function testGivenStoredLoggingValueUnderIntegrationsKeyWhenCheckingLoggingThenStoredValueIsReturned(): void
    {
        // Arrange
        $configMock = $this->getMockBuilder(PunchoutGatewayConfig::class)
            ->onlyMethods(['getModuleConfig'])
            ->getMock();

        $configMock->method('getModuleConfig')
            ->willReturnCallback(fn (string $key, mixed $default = null): mixed => $key === static::KEY_ENABLE_LOGGING ? true : $default);

        // Act & Assert
        $this->assertTrue($configMock->isLoggingEnabled());
    }
}
