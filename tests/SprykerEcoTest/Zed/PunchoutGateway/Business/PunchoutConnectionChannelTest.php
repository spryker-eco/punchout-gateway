<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutCxmlConfigurationTransfer;
use Orm\Zed\PunchoutGateway\Persistence\SpyPunchoutConnectionQuery;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\PunchoutGateway\DefaultCxmlProcessorPlugin;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayBusinessTester;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group PunchoutConnectionChannelTest
 */
class PunchoutConnectionChannelTest extends Unit
{
    use LocatorHelperTrait;

    protected const string FRONTEND_START_URL = 'https://shop.example.com/punchout';

    protected PunchoutGatewayBusinessTester $tester;

    public function testGivenStorefrontApiConnectionWhenCreatingThenIsApiAndFrontendStartUrlAreSavedAndRead(): void
    {
        // Arrange
        $punchoutConnectionTransfer = $this->buildCxmlConnectionTransfer()
            ->setIsApi(true)
            ->setFrontendStartUrl(static::FRONTEND_START_URL);

        // Act
        $idPunchoutConnection = $this->tester->getFacade()->createPunchoutConnection($punchoutConnectionTransfer)->getIdPunchoutConnectionOrFail();

        // Assert
        $foundPunchoutConnectionTransfer = $this->tester->getFacade()->findPunchoutConnectionById($idPunchoutConnection);
        $this->assertTrue($foundPunchoutConnectionTransfer->getIsApi());
        $this->assertSame(static::FRONTEND_START_URL, $foundPunchoutConnectionTransfer->getFrontendStartUrl());
    }

    public function testGivenConnectionWithoutChannelKeysWhenFindingByIdThenIsApiIsFalse(): void
    {
        // Arrange
        $punchoutConnectionTransfer = $this->tester->havePunchoutConnection(['fk_store' => $this->getIdStore()]);

        // Act
        $foundPunchoutConnectionTransfer = $this->tester->getFacade()->findPunchoutConnectionById($punchoutConnectionTransfer->getIdPunchoutConnectionOrFail());

        // Assert
        $this->assertFalse($foundPunchoutConnectionTransfer->getIsApi());
        $this->assertNull($foundPunchoutConnectionTransfer->getFrontendStartUrl());
    }

    public function testGivenStorefrontApiConnectionWhenUpdatingToYvesThenFrontendStartUrlIsRemoved(): void
    {
        // Arrange
        $punchoutConnectionTransfer = $this->haveStorefrontApiConnection();
        $punchoutConnectionTransfer->setIsApi(false);

        // Act
        $this->tester->getFacade()->updatePunchoutConnection($punchoutConnectionTransfer);

        // Assert
        $configuration = $this->getStoredConfiguration($punchoutConnectionTransfer->getIdPunchoutConnectionOrFail());
        $this->assertFalse($configuration[PunchoutGatewayConfig::CONFIGURATION_KEY_IS_API]);
        $this->assertArrayNotHasKey(PunchoutGatewayConfig::CONFIGURATION_KEY_FRONTEND_START_URL, $configuration);
    }

    public function testGivenStorefrontApiConnectionWhenUpdatingWithoutChannelThenStoredChannelIsKept(): void
    {
        // Arrange
        $punchoutConnectionTransfer = $this->haveStorefrontApiConnection();
        $punchoutConnectionTransfer->setIsApi(null);

        // Act
        $this->tester->getFacade()->updatePunchoutConnection($punchoutConnectionTransfer);

        // Assert
        $foundPunchoutConnectionTransfer = $this->tester->getFacade()->findPunchoutConnectionById($punchoutConnectionTransfer->getIdPunchoutConnectionOrFail());
        $this->assertTrue($foundPunchoutConnectionTransfer->getIsApi());
        $this->assertSame(static::FRONTEND_START_URL, $foundPunchoutConnectionTransfer->getFrontendStartUrl());
    }

    protected function buildCxmlConnectionTransfer(): PunchoutConnectionTransfer
    {
        return (new PunchoutConnectionTransfer())
            ->setName(sprintf('TestConnection_%s', uniqid()))
            ->setIdStore($this->getIdStore())
            ->setProtocolType(PunchoutGatewayConfig::PROTOCOL_TYPE_CXML)
            ->setProcessorPluginClass(DefaultCxmlProcessorPlugin::class)
            ->setIsActive(true)
            ->setCxmlConfiguration(
                (new PunchoutCxmlConfigurationTransfer())
                    ->setSenderIdentity(sprintf('TestIdentity_%s', uniqid()))
                    ->setSenderSharedSecret('test-secret'),
            );
    }

    protected function haveStorefrontApiConnection(): PunchoutConnectionTransfer
    {
        return $this->tester->havePunchoutConnection([
            'fk_store' => $this->getIdStore(),
            'configuration' => json_encode([
                PunchoutGatewayConfig::CONFIGURATION_KEY_IS_API => true,
                PunchoutGatewayConfig::CONFIGURATION_KEY_FRONTEND_START_URL => static::FRONTEND_START_URL,
            ]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getStoredConfiguration(int $idPunchoutConnection): array
    {
        $punchoutConnectionEntity = SpyPunchoutConnectionQuery::create()->findOneByIdPunchoutConnection($idPunchoutConnection);

        return json_decode($punchoutConnectionEntity->getConfiguration(), true);
    }

    protected function getIdStore(): int
    {
        return $this->getLocator()->store()->facade()->getAllStores()[0]->getIdStoreOrFail();
    }
}
