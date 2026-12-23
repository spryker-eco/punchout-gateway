<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway\Business\Logger;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Spryker\Shared\Log\Config\LoggerConfigInterface;
use SprykerEco\Shared\PunchoutGateway\Logger\PunchoutLogger;

/**
 * @group SprykerEcoTest
 * @group Zed
 * @group PunchoutGateway
 * @group Business
 * @group Logger
 * @group PunchoutLoggerTest
 */
class PunchoutLoggerTest extends Unit
{
    protected const string SESSION_TOKEN = 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6';

    protected const string SESSION_TOKEN_PREFIX = 'a1b2c3';

    public function testGivenResponseWithSessionTokensWhenLoggingSessionStartThenNoLogEntryContainsTheToken(): void
    {
        // Arrange
        $testHandler = new TestHandler();
        $punchoutLogger = $this->createPunchoutLogger(new Logger('test', [$testHandler]));

        $punchoutSessionTransfer = (new PunchoutSessionTransfer())
            ->setIdPunchoutSession(7)
            ->setSessionToken(static::SESSION_TOKEN);

        $responseTransfer = (new PunchoutSessionStartResponseTransfer())
            ->setIsSuccess(true)
            ->setPunchoutSession($punchoutSessionTransfer)
            ->setQuote((new QuoteTransfer())->setPunchoutSession($punchoutSessionTransfer));

        // Act
        $punchoutLogger->logSessionStarted($responseTransfer);
        $punchoutLogger->logSessionStartFailed($responseTransfer);

        // Assert
        $records = $testHandler->getRecords();
        $this->assertCount(2, $records);

        foreach ($records as $record) {
            $this->assertStringNotContainsString(static::SESSION_TOKEN, (string)json_encode($record->context));
            $this->assertSame(7, $record->context['punchoutSession']['idPunchoutSession']);
        }
    }

    public function testGivenGenericContextWithSessionTokenWhenLoggingThenTheTokenIsStrippedToThePrefix(): void
    {
        // Arrange
        $testHandler = new TestHandler();
        $punchoutLogger = $this->createPunchoutLogger(new Logger('test', [$testHandler]));

        // Act
        $punchoutLogger->logGenericErrorMessage('error', ['sessionToken' => static::SESSION_TOKEN, 'idPunchoutSession' => 7]);
        $punchoutLogger->logGenericInfoMessage('info', ['session' => ['session_token' => static::SESSION_TOKEN]]);

        // Assert
        $records = $testHandler->getRecords();
        $this->assertSame(['sessionToken' => static::SESSION_TOKEN_PREFIX, 'idPunchoutSession' => 7], $records[0]->context);
        $this->assertSame(['session' => ['session_token' => static::SESSION_TOKEN_PREFIX]], $records[1]->context);
    }

    protected function createPunchoutLogger(LoggerInterface $logger): PunchoutLogger
    {
        return new class ($logger) extends PunchoutLogger {
            public function __construct(protected LoggerInterface $capturingLogger)
            {
            }

            protected function getLogger(?LoggerConfigInterface $loggerConfig = null): LoggerInterface
            {
                return $this->capturingLogger;
            }
        };
    }
}
