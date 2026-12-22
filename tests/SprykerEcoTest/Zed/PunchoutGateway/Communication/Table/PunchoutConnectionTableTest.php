<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Communication\Table;

use Codeception\Test\Unit;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Communication\PunchoutGatewayCommunicationFactory;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayCommunicationTester;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\ChainLoader;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Communication
 * @group Table
 * @group PunchoutConnectionTableTest
 */
class PunchoutConnectionTableTest extends Unit
{
    use LocatorHelperTrait;

    /**
     * @uses \Spryker\Zed\Twig\Communication\Plugin\Application\TwigApplicationPlugin::SERVICE_TWIG
     */
    protected const string SERVICE_TWIG = 'twig';

    /**
     * @uses \Spryker\Zed\Gui\Communication\Table\AbstractTable::getRequest()
     */
    protected const string SERVICE_REQUEST = 'request';

    /**
     * @uses \Spryker\Zed\Gui\Communication\Table\AbstractTable::SERVICE_TRANSLATOR
     */
    protected const string SERVICE_TRANSLATOR = 'translator';

    protected const string KEY_DATA = 'data';

    protected const int COLUMN_INDEX_ID = 0;

    protected const int COLUMN_INDEX_CHANNEL = 3;

    protected const string TRANSLATION_PREFIX = 'translated: ';

    protected PunchoutGatewayCommunicationTester $tester;

    public function testGivenConnectionsOfBothChannelsWhenFetchingDataThenChannelColumnShowsTheTranslatedChannel(): void
    {
        // Arrange
        $this->registerApplicationServices();
        $idYvesConnection = $this->haveConnection(json_encode([]));
        $idStorefrontApiConnection = $this->haveConnection(json_encode([PunchoutGatewayConfig::CONFIGURATION_KEY_IS_API => true]));

        // Act
        $channelsByIdConnection = $this->getChannelsByIdConnection();

        // Assert
        $this->assertSame(static::TRANSLATION_PREFIX . 'Channel: Yves', $channelsByIdConnection[$idYvesConnection]);
        $this->assertSame(static::TRANSLATION_PREFIX . 'Channel: Storefront API', $channelsByIdConnection[$idStorefrontApiConnection]);
    }

    protected function haveConnection(string $configuration): int
    {
        return $this->tester->havePunchoutConnection([
            'fk_store' => $this->getLocator()->store()->facade()->getAllStores()[0]->getIdStoreOrFail(),
            'configuration' => $configuration,
        ])->getIdPunchoutConnectionOrFail();
    }

    /**
     * @return array<int, string>
     */
    protected function getChannelsByIdConnection(): array
    {
        $tableData = (new PunchoutGatewayCommunicationFactory())->createPunchoutConnectionTable()->fetchData();

        return array_column($tableData[static::KEY_DATA], static::COLUMN_INDEX_CHANNEL, static::COLUMN_INDEX_ID);
    }

    protected function registerApplicationServices(): void
    {
        $this->tester->getContainer()->set(static::SERVICE_REQUEST, new Request());

        $twigMock = $this->getMockBuilder(Environment::class)
            ->disableOriginalConstructor()
            ->getMock();
        $twigMock->method('render')->willReturn('Rendered template');
        $twigMock->method('getLoader')->willReturn(new ChainLoader());

        $this->tester->getContainer()->set(static::SERVICE_TWIG, $twigMock);

        $translatorMock = $this->createMock(TranslatorInterface::class);
        $translatorMock->method('trans')->willReturnCallback(fn (string $id): string => static::TRANSLATION_PREFIX . $id);
        $this->tester->getContainer()->set(static::SERVICE_TRANSLATOR, $translatorMock);
    }
}
