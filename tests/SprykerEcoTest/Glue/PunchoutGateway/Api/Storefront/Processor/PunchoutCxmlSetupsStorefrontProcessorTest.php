<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Glue\PunchoutGateway\Api\Storefront\Processor;

use Codeception\Test\Unit;
use CXml\Model\Response\PunchOutSetupResponse;
use Generated\Shared\Transfer\PunchoutCxmlSetupRequestTransfer;
use Generated\Shared\Transfer\PunchoutSetupResponseTransfer;
use SprykerEco\Client\PunchoutGateway\PunchoutGatewayClientInterface;
use SprykerEco\Glue\PunchoutGateway\Api\Storefront\Processor\PunchoutCxmlSetupsStorefrontProcessor;
use SprykerEcoTest\Glue\PunchoutGateway\PunchoutGatewayGlueTester;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @group SprykerEcoTest
 * @group Glue
 * @group PunchoutGateway
 * @group Api
 * @group Storefront
 * @group Processor
 * @group PunchoutCxmlSetupsStorefrontProcessorTest
 */
class PunchoutCxmlSetupsStorefrontProcessorTest extends Unit
{
    protected const string START_PAGE_URL = 'https://frontend.example.com/punchout?session=abc123';

    protected const string RAW_XML = '<cXML payloadID="1@buyer.example.com"/>';

    protected const string URI = '/punchout-cxml-setup/buyer-company';

    protected const string HEADER_CONTENT_TYPE = 'Content-Type';

    protected const string CONTENT_TYPE_XML = 'text/xml';

    protected const string STATUS_CODE_ERROR = '500';

    protected const string STATUS_TEXT_ERROR = 'Internal Server Error';

    protected const int CXML_STATUS_CODE_ERROR = 500;

    protected PunchoutGatewayGlueTester $tester;

    protected ?PunchoutCxmlSetupRequestTransfer $sentPunchoutCxmlSetupRequestTransfer = null;

    public function testGivenSuccessfulSetupWhenProcessingThenCxmlSetupResponseWithStartPageIsReturned(): void
    {
        // Arrange
        $processor = $this->createProcessor((new PunchoutSetupResponseTransfer())
            ->setIsSuccess(true)
            ->setStartPageUrl(static::START_PAGE_URL));

        // Act
        $response = $this->tester->processPostRequest($processor, $this->createRequest());

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(static::CONTENT_TYPE_XML, $response->headers->get(static::HEADER_CONTENT_TYPE));
        $cxml = $this->tester->getPunchoutGatewayService()->decodeCxml((string)$response->getContent());
        $this->assertInstanceOf(PunchOutSetupResponse::class, $cxml->response?->payload);
        $this->assertSame(static::START_PAGE_URL, $cxml->response->payload->startPage->url);
    }

    public function testGivenSetupRequestWhenProcessingThenClientGetsApiRequestWithRawXml(): void
    {
        // Arrange
        $processor = $this->createProcessor((new PunchoutSetupResponseTransfer())
            ->setIsSuccess(true)
            ->setStartPageUrl(static::START_PAGE_URL));

        // Act
        $this->tester->processPostRequest($processor, $this->createRequest());

        // Assert
        $this->assertTrue($this->sentPunchoutCxmlSetupRequestTransfer->getIsApiRequest());
        $this->assertSame(static::RAW_XML, $this->sentPunchoutCxmlSetupRequestTransfer->getRawXml());
    }

    public function testGivenFailedSetupWhenProcessingThenCxmlErrorDocumentWithUnauthorizedIsReturned(): void
    {
        // Arrange
        $processor = $this->createProcessor((new PunchoutSetupResponseTransfer())
            ->setIsSuccess(false)
            ->setStatusCode(static::STATUS_CODE_ERROR)
            ->setStatusText(static::STATUS_TEXT_ERROR));

        // Act
        $response = $this->tester->processPostRequest($processor, $this->createRequest());

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertSame(static::CONTENT_TYPE_XML, $response->headers->get(static::HEADER_CONTENT_TYPE));
        $cxml = $this->tester->getPunchoutGatewayService()->decodeCxml((string)$response->getContent());
        $this->assertSame(static::CXML_STATUS_CODE_ERROR, $cxml->response?->status->code);
    }

    protected function createProcessor(PunchoutSetupResponseTransfer $punchoutSetupResponseTransfer): PunchoutCxmlSetupsStorefrontProcessor
    {
        $punchoutGatewayClientMock = $this->createMock(PunchoutGatewayClientInterface::class);
        $punchoutGatewayClientMock
            ->method('processPunchoutCxmlSetupRequest')
            ->willReturnCallback(function (PunchoutCxmlSetupRequestTransfer $punchoutCxmlSetupRequestTransfer) use ($punchoutSetupResponseTransfer): PunchoutSetupResponseTransfer {
                $this->sentPunchoutCxmlSetupRequestTransfer = $punchoutCxmlSetupRequestTransfer;

                return $punchoutSetupResponseTransfer;
            });

        return new PunchoutCxmlSetupsStorefrontProcessor($punchoutGatewayClientMock, $this->tester->getPunchoutGatewayService());
    }

    protected function createRequest(): Request
    {
        return Request::create(
            static::URI,
            Request::METHOD_POST,
            [],
            [],
            [],
            ['CONTENT_TYPE' => static::CONTENT_TYPE_XML],
            static::RAW_XML,
        );
    }
}
