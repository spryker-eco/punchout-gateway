<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Service\PunchoutGateway;

use Codeception\Test\Unit;
use CXml\Model\Response\PunchOutSetupResponse;
use Generated\Shared\Transfer\PunchoutSetupResponseTransfer;
use SprykerEco\Service\PunchoutGateway\PunchoutGatewayServiceInterface;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * @group SprykerEcoTest
 * @group Service
 * @group PunchoutGateway
 * @group PunchoutGatewayService
 * @group BuildCxmlSetupResponseXmlTest
 */
class BuildCxmlSetupResponseXmlTest extends Unit
{
    use LocatorHelperTrait;

    protected const string START_PAGE_URL = 'https://shop.example.com/punchout?session=abc123';

    protected PunchoutGatewayServiceTester $tester;

    public function testGivenSuccessfulResponseWhenBuildingXmlThenPunchOutSetupResponseWithStartPageIsReturned(): void
    {
        // Arrange
        $punchoutSetupResponseTransfer = (new PunchoutSetupResponseTransfer())
            ->setIsSuccess(true)
            ->setStartPageUrl(static::START_PAGE_URL);

        // Act
        $xml = $this->createService()->buildCxmlSetupResponseXml($punchoutSetupResponseTransfer);

        // Assert
        $cxml = $this->createService()->decodeCxml($xml);
        $this->assertInstanceOf(PunchOutSetupResponse::class, $cxml->response?->payload);
        $this->assertSame(static::START_PAGE_URL, $cxml->response->payload->startPage->url);
        $this->assertSame(200, $cxml->response->status->code);
    }

    public function testGivenFailedResponseWhenBuildingXmlThenStatusDocumentWithErrorIsReturned(): void
    {
        // Arrange
        $punchoutSetupResponseTransfer = (new PunchoutSetupResponseTransfer())
            ->setIsSuccess(false)
            ->setStatusCode('500')
            ->setStatusText('Internal Server Error')
            ->setErrorMessage('Authentication failed');

        // Act
        $xml = $this->createService()->buildCxmlSetupResponseXml($punchoutSetupResponseTransfer);

        // Assert
        $cxml = $this->createService()->decodeCxml($xml);
        $this->assertSame(500, $cxml->response?->status->code);
        $this->assertSame('Internal Server Error', $cxml->response->status->text);
        $this->assertSame('Authentication failed', $cxml->response->status->message);
    }

    protected function createService(): PunchoutGatewayServiceInterface
    {
        return $this->getLocator()->punchoutGateway()->service();
    }
}
