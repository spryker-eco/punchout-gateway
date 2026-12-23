<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutCxmlSetupRequestTransfer;
use Generated\Shared\Transfer\PunchoutSetupResponseTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use SprykerEco\Shared\PunchoutGateway\Logger\PunchoutLoggerInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig as ZedPunchoutGatewayConfig;
use SprykerEcoTest\Zed\PunchoutGateway\Helper\CxmlRequestBuilder;
use SprykerEcoTest\Zed\PunchoutGateway\Plugin\EmptySessionTokenCxmlProcessorPlugin;
use SprykerEcoTest\Zed\PunchoutGateway\Plugin\NoStartUrlCxmlProcessorPlugin;
use SprykerEcoTest\Zed\PunchoutGateway\Plugin\YvesStartUrlCxmlProcessorPlugin;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayBusinessTester;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group ProcessPunchoutCxmlSetupRequestChannelTest
 */
class ProcessPunchoutCxmlSetupRequestChannelTest extends Unit
{
    use LocatorHelperTrait;

    protected const string SHARED_SECRET = 'test-secret';

    protected const string FRONTEND_START_URL = 'https://frontend.example.com/punchout';

    protected PunchoutGatewayBusinessTester $tester;

    protected StoreTransfer $storeTransfer;

    protected function _before(): void
    {
        $this->storeTransfer = $this->getLocator()->store()->facade()->getAllStores()[0];
        $this->tester->addCurrentStore($this->storeTransfer);
    }

    public function testGivenStorefrontApiConnectionAndRequestWhenProcessingSetupRequestThenStartPageIsTheFrontendStartUrlWithToken(): void
    {
        // Arrange
        $rawXml = $this->haveConnectionAndCustomer(['is_api' => true, 'frontend_start_url' => static::FRONTEND_START_URL]);

        // Act
        $responseTransfer = $this->processSetupRequest($rawXml, true);

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccess(), $responseTransfer->getErrorMessage() ?? '');
        $this->assertMatchesRegularExpression(
            sprintf('#^%s\?session=[0-9a-f]{%d}$#', preg_quote(static::FRONTEND_START_URL, '#'), (new ZedPunchoutGatewayConfig())->getSessionTokenLength()),
            $responseTransfer->getStartPageUrl(),
        );
        $this->assertSessionTokenValidityIsStorefrontApiValidity($responseTransfer);
    }

    public function testGivenYvesConnectionAndRequestWhenProcessingSetupRequestThenStartPageIsTheRelativeYvesStartUrl(): void
    {
        // Arrange
        $rawXml = $this->haveConnectionAndCustomer();

        // Act
        $responseTransfer = $this->processSetupRequest($rawXml, false);

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccess(), $responseTransfer->getErrorMessage() ?? '');
        $this->assertStringStartsWith('/punchout-cxml-start?session=', $responseTransfer->getStartPageUrl());
    }

    public function testGivenYvesConnectionAndStorefrontApiRequestWhenProcessingSetupRequestThenConnectionIsNotFound(): void
    {
        // Arrange
        $rawXml = $this->haveConnectionAndCustomer();

        // Act
        $responseTransfer = $this->processSetupRequest($rawXml, true);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame(PunchoutGatewayConfig::ERROR_CONNECTION_NOT_FOUND, $responseTransfer->getErrorMessage());
    }

    public function testGivenStorefrontApiConnectionAndRequestWithoutChannelWhenProcessingSetupRequestThenConnectionIsNotFound(): void
    {
        // Arrange
        $rawXml = $this->haveConnectionAndCustomer(['is_api' => true, 'frontend_start_url' => static::FRONTEND_START_URL]);

        // Act
        $responseTransfer = $this->processSetupRequest($rawXml, null);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame(PunchoutGatewayConfig::ERROR_CONNECTION_NOT_FOUND, $responseTransfer->getErrorMessage());
    }

    public function testGivenStorefrontApiConnectionWithoutFrontendStartUrlWhenProcessingSetupRequestThenConnectionIsNotFound(): void
    {
        // Arrange
        $rawXml = $this->haveConnectionAndCustomer(['is_api' => true]);

        // Act
        $responseTransfer = $this->processSetupRequest($rawXml, true);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame(PunchoutGatewayConfig::ERROR_CONNECTION_NOT_FOUND, $responseTransfer->getErrorMessage());
    }

    public function testGivenStorefrontApiConnectionWithPluginThatSetsYvesStartUrlWhenProcessingSetupRequestThenErrorIsReturnedAndLogged(): void
    {
        // Arrange
        $rawXml = $this->haveConnectionAndCustomer([
            'is_api' => true,
            'frontend_start_url' => static::FRONTEND_START_URL,
            'processor_plugin_class' => YvesStartUrlCxmlProcessorPlugin::class,
        ]);
        $loggedErrors = $this->mockPunchoutLoggerErrors();

        // Act
        $responseTransfer = $this->processSetupRequest($rawXml, true);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertContains(
            [PunchoutGatewayConfig::ERROR_START_URL_INVALID, [PunchoutGatewayConfig::LOG_CONTEXT_PROCESSOR_PLUGIN_CLASS => YvesStartUrlCxmlProcessorPlugin::class]],
            $loggedErrors->getArrayCopy(),
        );
    }

    public function testGivenStorefrontApiConnectionWithPluginThatSetsEmptySessionTokenWhenProcessingSetupRequestThenErrorIsReturnedAndLogged(): void
    {
        // Arrange
        $rawXml = $this->haveConnectionAndCustomer([
            'is_api' => true,
            'frontend_start_url' => static::FRONTEND_START_URL,
            'processor_plugin_class' => EmptySessionTokenCxmlProcessorPlugin::class,
        ]);
        $loggedErrors = $this->mockPunchoutLoggerErrors();

        // Act
        $responseTransfer = $this->processSetupRequest($rawXml, true);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertContains(
            [PunchoutGatewayConfig::ERROR_START_URL_INVALID, [PunchoutGatewayConfig::LOG_CONTEXT_PROCESSOR_PLUGIN_CLASS => EmptySessionTokenCxmlProcessorPlugin::class]],
            $loggedErrors->getArrayCopy(),
        );
    }

    public function testGivenStorefrontApiConnectionWithPluginThatSetsNoStartUrlWhenProcessingSetupRequestThenErrorIsReturnedAndLogged(): void
    {
        // Arrange
        $rawXml = $this->haveConnectionAndCustomer([
            'is_api' => true,
            'frontend_start_url' => static::FRONTEND_START_URL,
            'processor_plugin_class' => NoStartUrlCxmlProcessorPlugin::class,
        ]);
        $loggedErrors = $this->mockPunchoutLoggerErrors();

        // Act
        $responseTransfer = $this->processSetupRequest($rawXml, true);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertContains(
            [PunchoutGatewayConfig::ERROR_START_URL_INVALID, [PunchoutGatewayConfig::LOG_CONTEXT_PROCESSOR_PLUGIN_CLASS => NoStartUrlCxmlProcessorPlugin::class]],
            $loggedErrors->getArrayCopy(),
        );
    }

    /**
     * @param array<string, mixed> $connectionSeed
     */
    protected function haveConnectionAndCustomer(array $connectionSeed = []): string
    {
        $senderIdentity = sprintf('TestIdentity_%s', uniqid());
        $email = sprintf('test_%s@example.com', uniqid());

        $this->tester->haveConfirmedCustomer(['email' => $email]);
        $this->tester->havePunchoutConnection(array_merge([
            'fk_store' => $this->storeTransfer->getIdStore(),
            'sender_identity' => $senderIdentity,
            'shared_secret' => static::SHARED_SECRET,
        ], $connectionSeed));

        return CxmlRequestBuilder::buildSetupRequest(
            (new PunchoutCxmlSetupRequestTransfer())
                ->setSenderIdentity($senderIdentity)
                ->setSenderSharedSecret(static::SHARED_SECRET)
                ->setOperation(PunchoutGatewayConfig::OPERATION_CREATE)
                ->setBuyerCookie(uniqid('cookie_'))
                ->setBrowserFormPostUrl('https://test.local/return')
                ->setExtrinsicFields(['UserEmail' => $email]),
        );
    }

    protected function processSetupRequest(string $rawXml, ?bool $isApiRequest): PunchoutSetupResponseTransfer
    {
        return $this->tester->getFacade()->processPunchoutCxmlSetupRequest(
            (new PunchoutCxmlSetupRequestTransfer())
                ->setRawXml($rawXml)
                ->setIsApiRequest($isApiRequest),
        );
    }

    /**
     * @return \ArrayObject<int, array<mixed>>
     */
    protected function mockPunchoutLoggerErrors(): ArrayObject
    {
        $loggedErrors = new ArrayObject();
        $punchoutLoggerMock = $this->createMock(PunchoutLoggerInterface::class);
        $punchoutLoggerMock->method('logGenericErrorMessage')
            ->willReturnCallback(function (string $message, array $context = []) use ($loggedErrors): void {
                $loggedErrors->append([$message, $context]);
            });
        $this->tester->mockFactoryMethod('getPunchoutLogger', $punchoutLoggerMock);

        return $loggedErrors;
    }

    protected function assertSessionTokenValidityIsStorefrontApiValidity(PunchoutSetupResponseTransfer $responseTransfer): void
    {
        parse_str((string)parse_url($responseTransfer->getStartPageUrl(), PHP_URL_QUERY), $query);
        $sessionTransfer = $this->tester->findPunchoutSessionBySessionToken($query[PunchoutGatewayConfig::FRONTEND_START_URL_SESSION_PARAMETER]);
        $validityInSeconds = strtotime($sessionTransfer->getValidToOrFail()) - time();
        $expectedValidityInSeconds = (new ZedPunchoutGatewayConfig())->getStorefrontApiSessionTokenValidityInSeconds();

        $this->assertGreaterThan($expectedValidityInSeconds - 10, $validityInSeconds);
        $this->assertLessThanOrEqual($expectedValidityInSeconds, $validityInSeconds);
    }
}
