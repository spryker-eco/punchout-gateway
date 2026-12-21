<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business;

use Codeception\Test\Unit;
use DateTime;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use SprykerEco\Shared\PunchoutGateway\Logger\PunchoutLoggerInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\PunchoutGateway\DefaultCxmlProcessorPlugin;
use SprykerEco\Zed\PunchoutGateway\Communication\Plugin\PunchoutGateway\DefaultOciProcessorPlugin;
use SprykerEcoTest\Zed\PunchoutGateway\PunchoutGatewayBusinessTester;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group StartPunchoutCxmlSessionTest
 */
class StartPunchoutCxmlSessionTest extends Unit
{
    use LocatorHelperTrait;

    protected PunchoutGatewayBusinessTester $tester;

    protected StoreTransfer $storeTransfer;

    protected function _before(): void
    {
        $this->storeTransfer = $this->getLocator()->store()->facade()->getAllStores()[0];
    }

    public function testStartCxmlSessionWithQuoteReturnsSuccessfulResponse(): void
    {
        $customerTransfer = $this->tester->haveConfirmedCustomer(['storeName' => $this->storeTransfer->getName()]);
        $connectionTransfer = $this->createCxmlConnection();
        $quoteTransfer = $this->createQuoteForCustomer($customerTransfer);

        $sessionTransfer = $this->tester->havePunchoutSession([
            'fk_punchout_connection' => $connectionTransfer->getIdPunchoutConnection(),
            'fk_customer' => $customerTransfer->getIdCustomer(),
            'fk_quote' => $quoteTransfer->getIdQuote(),
        ]);

        $responseTransfer = $this->tester->getFacade()->startPunchoutCxmlSession(
            $this->buildSessionStartRequest($sessionTransfer->getSessionToken()),
        );

        $this->assertTrue($responseTransfer->getIsSuccess(), $responseTransfer->getErrorMessage() ?? '');
        $this->assertNotNull($responseTransfer->getCustomer());
        $this->assertSame($customerTransfer->getIdCustomer(), $responseTransfer->getCustomer()->getIdCustomer());
        $this->assertSame($this->storeTransfer->getName(), $responseTransfer->getStoreName());
        $this->assertNotNull($responseTransfer->getQuote());
        $this->assertSame($quoteTransfer->getIdQuote(), $responseTransfer->getQuote()->getIdQuote());
        // Quote's customer is overridden with the freshly resolved customer
        $this->assertSame($customerTransfer->getIdCustomer(), $responseTransfer->getQuote()->getCustomer()->getIdCustomer());
    }

    public function testStartCxmlSessionWithInvalidTokenReturnsError(): void
    {
        $responseTransfer = $this->tester->getFacade()->startPunchoutCxmlSession(
            $this->buildSessionStartRequest(sprintf('nonexistent_token_%s', uniqid())),
        );

        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame('PunchOut session is invalid or expired', $responseTransfer->getErrorMessage());
    }

    public function testStartCxmlSessionWithUnknownTokenLogsTheSessionNotFoundErrorWithTheToken(): void
    {
        // Arrange
        $sessionToken = sprintf('abcdef_unknown_token_%s', uniqid());
        $punchoutLoggerMock = $this->createMock(PunchoutLoggerInterface::class);
        $punchoutLoggerMock->expects($this->once())
            ->method('logGenericErrorMessage')
            ->with(
                SharedPunchoutGatewayConfig::ERROR_SESSION_NOT_FOUND,
                [PunchoutSessionTransfer::SESSION_TOKEN => $sessionToken],
            );
        $this->tester->mockFactoryMethod('getPunchoutLogger', $punchoutLoggerMock);

        // Act
        $responseTransfer = $this->tester->getFacade()->startPunchoutCxmlSession(
            $this->buildSessionStartRequest($sessionToken),
        );

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
    }

    public function testStartCxmlSessionWithExpiredSessionReturnsError(): void
    {
        $customerTransfer = $this->tester->haveConfirmedCustomer(['storeName' => $this->storeTransfer->getName()]);
        $connectionTransfer = $this->createCxmlConnection();
        $quoteTransfer = $this->createQuoteForCustomer($customerTransfer);

        $sessionTransfer = $this->tester->havePunchoutSession([
            'fk_punchout_connection' => $connectionTransfer->getIdPunchoutConnection(),
            'fk_customer' => $customerTransfer->getIdCustomer(),
            'fk_quote' => $quoteTransfer->getIdQuote(),
            'valid_to' => new DateTime('-1 hour'),
        ]);

        $responseTransfer = $this->tester->getFacade()->startPunchoutCxmlSession(
            $this->buildSessionStartRequest($sessionTransfer->getSessionToken()),
        );

        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame('PunchOut session is invalid or expired', $responseTransfer->getErrorMessage());
    }

    public function testStartCxmlSessionWithInactiveConnectionReturnsError(): void
    {
        $customerTransfer = $this->tester->haveConfirmedCustomer(['storeName' => $this->storeTransfer->getName()]);
        $connectionTransfer = $this->createCxmlConnection(['is_active' => false]);
        $quoteTransfer = $this->createQuoteForCustomer($customerTransfer);

        $sessionTransfer = $this->tester->havePunchoutSession([
            'fk_punchout_connection' => $connectionTransfer->getIdPunchoutConnection(),
            'fk_customer' => $customerTransfer->getIdCustomer(),
            'fk_quote' => $quoteTransfer->getIdQuote(),
        ]);

        $responseTransfer = $this->tester->getFacade()->startPunchoutCxmlSession(
            $this->buildSessionStartRequest($sessionTransfer->getSessionToken()),
        );

        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame('PunchOut session is invalid or expired', $responseTransfer->getErrorMessage());
    }

    public function testStartCxmlSessionWithSessionOfStorefrontApiConnectionReturnsError(): void
    {
        // Arrange
        $sessionToken = $this->haveSessionForConnection(['is_api' => true, 'frontend_start_url' => 'https://frontend.example.com/punchout']);

        // Act
        $responseTransfer = $this->tester->getFacade()->startPunchoutCxmlSession($this->buildSessionStartRequest($sessionToken));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame('PunchOut session is invalid or expired', $responseTransfer->getErrorMessage());
    }

    public function testStartCxmlSessionWithOciSessionReturnsError(): void
    {
        // Arrange
        $sessionToken = $this->haveSessionForConnection([
            'protocol_type' => SharedPunchoutGatewayConfig::PROTOCOL_TYPE_OCI,
            'processor_plugin_class' => DefaultOciProcessorPlugin::class,
        ]);

        // Act
        $responseTransfer = $this->tester->getFacade()->startPunchoutCxmlSession($this->buildSessionStartRequest($sessionToken));

        // Assert
        $this->assertFalse($responseTransfer->getIsSuccess());
        $this->assertSame('PunchOut session is invalid or expired', $responseTransfer->getErrorMessage());
    }

    /**
     * @param array<string, mixed> $connectionSeed
     */
    protected function haveSessionForConnection(array $connectionSeed): string
    {
        $customerTransfer = $this->tester->haveConfirmedCustomer(['storeName' => $this->storeTransfer->getName()]);
        $connectionTransfer = $this->createCxmlConnection($connectionSeed);

        return $this->tester->havePunchoutSession([
            'fk_punchout_connection' => $connectionTransfer->getIdPunchoutConnection(),
            'fk_customer' => $customerTransfer->getIdCustomer(),
            'fk_quote' => $this->createQuoteForCustomer($customerTransfer)->getIdQuote(),
        ])->getSessionTokenOrFail();
    }

    protected function buildSessionStartRequest(string $sessionToken): PunchoutSessionStartRequestTransfer
    {
        return (new PunchoutSessionStartRequestTransfer())
            ->setSessionToken($sessionToken);
    }

    protected function createCxmlConnection(array $overrides = []): PunchoutConnectionTransfer
    {
        return $this->tester->havePunchoutConnection(array_merge([
            'fk_store' => $this->storeTransfer->getIdStore(),
            'protocol_type' => 'cxml',
            'processor_plugin_class' => DefaultCxmlProcessorPlugin::class,
        ], $overrides));
    }

    protected function createQuoteForCustomer(CustomerTransfer $customerTransfer): QuoteTransfer
    {
        $storeTransfer = $this->tester->getLocator()->store()->facade()->getStoreByName($customerTransfer->getStoreNameOrFail());
        $currencyTransfer = $this->tester->getLocator()->currency()->facade()->fromIsoCode('EUR');

        $quoteTransfer = (new QuoteTransfer())
            ->setName((string)rand())
            ->setCustomer($customerTransfer)
            ->setStore($storeTransfer)
            ->setCurrency($currencyTransfer);

        return $this->tester->getLocator()->quote()->facade()->createQuote($quoteTransfer)->getQuoteTransfer();
    }
}
