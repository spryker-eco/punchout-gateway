<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business;

use Codeception\Test\Unit;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig;
use Symfony\Component\Yaml\Yaml;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group PunchoutGatewayConfigTest
 */
class PunchoutGatewayConfigTest extends Unit
{
    protected const string CONFIGURATION_YAML_PATH = __DIR__ . '/../../../../../resources/configuration/punchout_gateway.configuration.yml';

    protected const string KEY_ENABLE_LOGGING = 'integrations:punchout:logging:enable_logging';

    protected const string KEY_TOKEN_VALIDITY = 'integrations:punchout:session:start_url_validity_in_seconds';

    protected const string KEY_TOKEN_LENGTH = 'integrations:punchout:session:token_length';

    public function testGivenConfigurationYamlWhenReadingSettingKeysThenSharedKeyConstantsMatchTheYamlKeys(): void
    {
        // Arrange
        $settingKeys = $this->getYamlSettingKeys();

        // Assert
        $this->assertContains(SharedPunchoutGatewayConfig::CONFIGURATION_KEY_ENABLE_LOGGING, $settingKeys);
        $this->assertContains(SharedPunchoutGatewayConfig::CONFIGURATION_KEY_CXML_SESSION_START_URL_VALIDITY_IN_SECONDS, $settingKeys);
        $this->assertContains(SharedPunchoutGatewayConfig::CONFIGURATION_KEY_CXML_SESSION_TOKEN_LENGTH, $settingKeys);
    }

    public function testGivenStoredValuesUnderIntegrationsKeysWhenReadingConfigThenStoredValuesAreReturned(): void
    {
        // Arrange
        $config = $this->createConfigWithStoredValues([
            static::KEY_ENABLE_LOGGING => true,
            static::KEY_TOKEN_VALIDITY => 120,
            static::KEY_TOKEN_LENGTH => 48,
        ]);

        // Act & Assert
        $this->assertTrue($config->isLoggingEnabled());
        $this->assertSame(120, $config->getSessionTokenValidityInSeconds());
        $this->assertSame(48, $config->getSessionTokenLength());
    }

    public function testGivenStoredValuesWhenReadingDeprecatedMethodsThenTheSameValuesAreReturned(): void
    {
        // Arrange
        $config = $this->createConfigWithStoredValues([
            static::KEY_TOKEN_VALIDITY => 120,
            static::KEY_TOKEN_LENGTH => 48,
        ]);

        // Act & Assert
        $this->assertSame($config->getSessionTokenValidityInSeconds(), $config->getCxmlSessionStartUrlValidityInSeconds());
        $this->assertSame($config->getSessionTokenLength(), $config->getCxmlSessionTokenLength());
    }

    public function testGivenNoStoredValuesWhenReadingConfigThenDefaultsAreReturned(): void
    {
        // Arrange
        $config = $this->createConfigWithStoredValues([]);

        // Act & Assert
        $this->assertSame(600, $config->getSessionTokenValidityInSeconds());
        $this->assertSame(32, $config->getSessionTokenLength());
    }

    public function testGivenStoredBackOfficeTokenValidityWhenReadingStorefrontApiTokenValidityThenSixtySecondsAreReturned(): void
    {
        // Arrange
        $config = $this->createConfigWithStoredValues([
            static::KEY_TOKEN_VALIDITY => 120,
        ]);

        // Act & Assert
        $this->assertSame(60, $config->getStorefrontApiSessionTokenValidityInSeconds());
    }

    public function testWhenReadingStorefrontApiCustomerTokenTtlThenOneHourIntervalIsReturned(): void
    {
        // Act & Assert
        $this->assertSame('PT1H', (new PunchoutGatewayConfig())->getStorefrontApiCustomerTokenTtl());
    }

    public function testGivenConfigurationYamlWhenReadingTokenLengthMaximumThenItFitsTheSessionTokenColumn(): void
    {
        // Arrange
        $tokenLengthSetting = $this->getYamlSettings()[static::KEY_TOKEN_LENGTH];
        $maximum = null;

        foreach ($tokenLengthSetting['constraints'] as $constraint) {
            if (str_ends_with($constraint['type'], 'LessThanOrEqual')) {
                $maximum = $constraint['options']['value'];
            }
        }

        // Assert
        $this->assertSame(128, $maximum);
    }

    /**
     * @param array<string, mixed> $storedValues
     */
    protected function createConfigWithStoredValues(array $storedValues): PunchoutGatewayConfig
    {
        $configMock = $this->getMockBuilder(PunchoutGatewayConfig::class)
            ->onlyMethods(['getModuleConfig'])
            ->getMock();

        $configMock->method('getModuleConfig')
            ->willReturnCallback(fn (string $key, mixed $default = null): mixed => $storedValues[$key] ?? $default);

        return $configMock;
    }

    /**
     * @return list<string>
     */
    protected function getYamlSettingKeys(): array
    {
        return array_keys($this->getYamlSettings());
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function getYamlSettings(): array
    {
        $configuration = Yaml::parseFile(static::CONFIGURATION_YAML_PATH);
        $settings = [];

        foreach ($configuration['features'] as $feature) {
            foreach ($feature['tabs'] as $tab) {
                foreach ($tab['groups'] as $group) {
                    foreach ($group['settings'] as $setting) {
                        $settings[implode(':', [$feature['key'], $tab['key'], $group['key'], $setting['key']])] = $setting;
                    }
                }
            }
        }

        return $settings;
    }
}
