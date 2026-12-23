<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutOciLoginRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use SprykerEco\Shared\PunchoutGateway\Logger\PunchoutLoggerInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\PunchoutGateway\DefaultOciProcessorPlugin;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig as ZedPunchoutGatewayConfig;
use SprykerEcoTest\Zed\PunchoutGateway\Plugin\NoSessionTokenOciProcessorPlugin;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayBusinessTester;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group ProcessPunchoutOciLoginRequestChannelTest
 */
class ProcessPunchoutOciLoginRequestChannelTest extends Unit
{
    use LocatorHelperTrait;

    protected const string PASSWORD = 'test-password';

    protected const string HOOK_URL = 'https://buyer.example.com/punchout/return';

    protected const string FRONTEND_START_URL = 'https://frontend.example.com/punchout';

    protected PunchoutGatewayBusinessTester $tester;

    protected StoreTransfer $storeTransfer;

    protected function _before(): void
    {
        $this->storeTransfer = $this->getLocator()->store()->facade()->getAllStores()[0];
    }

    public function testGivenStorefrontApiConnectionAndRequestWhenProcessingLoginRequestThenRedirectUrlIsTheFrontendStartUrlWithToken(): void
    {
        // Arrange
        $ociLoginRequestTransfer = $this->haveConnectionAndLoginRequest(['is_api' => true, 'frontend_start_url' => static::FRONTEND_START_URL], true);

        // Act
        $responseTransfer = $this->tester->getFacade()->processPunchoutOciLoginRequest($ociLoginRequestTransfer);

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccess(), $responseTransfer->getErrorMessage() ?? '');
        $sessionTransfer = $this->findPunchoutSession($responseTransfer);
        $this->assertSame(
            sprintf('%s?session=%s', static::FRONTEND_START_URL, $sessionTransfer->getSessionTokenOrFail()),
            $responseTransfer->getRedirectUrl(),
        );
        $this->assertSessionToken($sessionTransfer, (new ZedPunchoutGatewayConfig())->getStorefrontApiSessionTokenValidityInSeconds());
    }

    public function testGivenYvesConnectionAndRequestWhenProcessingLoginRequestThenSessionHasTokenAndRedirectUrlIsTheOciDefaultStartUrl(): void
    {
        // Arrange
        $ociLoginRequestTransfer = $this->haveConnectionAndLoginRequest([], false);

        // Act
        $responseTransfer = $this->tester->getFacade()->processPunchoutOciLoginRequest($ociLoginRequestTransfer);

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccess(), $responseTransfer->getErrorMessage() ?? '');
        $this->assertSame('/', $responseTransfer->getRedirectUrl());
        $this->assertSessionToken($this->findPunchoutSession($responseTransfer), (new ZedPunchoutGatewayConfig())->getSessionTokenValidityInSeconds());
    }

    public function testGivenYvesConnectionAndStorefrontApiRequestWhenProcessingLoginRequestThenConnectionIsNotFound(): void
    {
        // Arrange
        $ociLoginRequestTransfer = $this->haveConnectionAndLoginRequest([], true);

        // Act
        $responseTransfer = $this->tester->getFacade()->processPunchoutOciLoginRequest($ociLoginRequestTransfer);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame(PunchoutGatewayConfig::ERROR_CONNECTION_NOT_FOUND, $responseTransfer->getErrorMessage());
    }

    public function testGivenStorefrontApiConnectionAndYvesRequestWhenProcessingLoginRequestThenConnectionIsNotFound(): void
    {
        // Arrange
        $ociLoginRequestTransfer = $this->haveConnectionAndLoginRequest(['is_api' => true, 'frontend_start_url' => static::FRONTEND_START_URL], false);

        // Act
        $responseTransfer = $this->tester->getFacade()->processPunchoutOciLoginRequest($ociLoginRequestTransfer);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame(PunchoutGatewayConfig::ERROR_CONNECTION_NOT_FOUND, $responseTransfer->getErrorMessage());
    }

    public function testGivenStorefrontApiConnectionWithoutFrontendStartUrlWhenProcessingLoginRequestThenConnectionIsNotFound(): void
    {
        // Arrange
        $ociLoginRequestTransfer = $this->haveConnectionAndLoginRequest(['is_api' => true], true);

        // Act
        $responseTransfer = $this->tester->getFacade()->processPunchoutOciLoginRequest($ociLoginRequestTransfer);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame(PunchoutGatewayConfig::ERROR_CONNECTION_NOT_FOUND, $responseTransfer->getErrorMessage());
    }

    public function testGivenStorefrontApiConnectionWithPluginThatSetsNoSessionTokenWhenProcessingLoginRequestThenErrorIsReturnedAndLogged(): void
    {
        // Arrange
        $ociLoginRequestTransfer = $this->haveConnectionAndLoginRequest([
            'is_api' => true,
            'frontend_start_url' => static::FRONTEND_START_URL,
            'processor_plugin_class' => NoSessionTokenOciProcessorPlugin::class,
        ], true);
        $loggedErrors = $this->mockPunchoutLoggerErrors();

        // Act
        $responseTransfer = $this->tester->getFacade()->processPunchoutOciLoginRequest($ociLoginRequestTransfer);

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertContains(
            [PunchoutGatewayConfig::ERROR_START_URL_INVALID, [PunchoutGatewayConfig::LOG_CONTEXT_PROCESSOR_PLUGIN_CLASS => NoSessionTokenOciProcessorPlugin::class]],
            $loggedErrors->getArrayCopy(),
        );
    }

    /**
     * @param array<string, mixed> $connectionSeed
     */
    protected function haveConnectionAndLoginRequest(array $connectionSeed, bool $isApiRequest): PunchoutOciLoginRequestTransfer
    {
        $requestUrl = sprintf('https://test.local/oci/%s', uniqid());
        $username = sprintf('TestUser_%s', uniqid());

        $customerTransfer = $this->tester->haveConfirmedCustomer(['storeName' => $this->storeTransfer->getName()]);
        $connectionTransfer = $this->tester->havePunchoutConnection(array_merge([
            'fk_store' => $this->storeTransfer->getIdStore(),
            'protocol_type' => PunchoutGatewayConfig::PROTOCOL_TYPE_OCI,
            'processor_plugin_class' => DefaultOciProcessorPlugin::class,
            'request_url' => $requestUrl,
        ], $connectionSeed));
        $this->tester->havePunchoutCredential([
            'fk_punchout_connection' => $connectionTransfer->getIdPunchoutConnection(),
            'fk_customer' => $customerTransfer->getIdCustomer(),
            'username' => $username,
            'password' => static::PASSWORD,
        ]);

        return (new PunchoutOciLoginRequestTransfer())
            ->setRequestUrl($requestUrl)
            ->setIsApiRequest($isApiRequest)
            ->setFormData([
                PunchoutGatewayConfig::OCI_DEFAULT_USERNAME_FIELD => $username,
                PunchoutGatewayConfig::OCI_DEFAULT_PASSWORD_FIELD => static::PASSWORD,
                PunchoutGatewayConfig::OCI_HOOK_URL_FIELD => static::HOOK_URL,
            ]);
    }

    protected function findPunchoutSession(PunchoutSessionStartResponseTransfer $responseTransfer): PunchoutSessionTransfer
    {
        return $this->tester->findPunchoutSessionByIdQuote($responseTransfer->getQuoteOrFail()->getIdQuoteOrFail());
    }

    protected function assertSessionToken(PunchoutSessionTransfer $sessionTransfer, int $expectedValidityInSeconds): void
    {
        $validityInSeconds = strtotime($sessionTransfer->getValidToOrFail()) - time();

        $this->assertMatchesRegularExpression(sprintf('/^[0-9a-f]{%d}$/', (new ZedPunchoutGatewayConfig())->getSessionTokenLength()), $sessionTransfer->getSessionTokenOrFail());
        $this->assertGreaterThan($expectedValidityInSeconds - 10, $validityInSeconds);
        $this->assertLessThanOrEqual($expectedValidityInSeconds, $validityInSeconds);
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
}
