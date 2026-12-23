<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Glue\PunchoutGateway\Api\Storefront\Processor;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PunchoutOciLoginRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use SprykerEco\Client\PunchoutGateway\PunchoutGatewayClientInterface;
use SprykerEco\Glue\PunchoutGateway\Api\Storefront\Processor\PunchoutOciLoginsStorefrontProcessor;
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
 * @group PunchoutOciLoginsStorefrontProcessorTest
 */
class PunchoutOciLoginsStorefrontProcessorTest extends Unit
{
    protected const string REDIRECT_URL = 'https://frontend.example.com/punchout?session=abc123';

    protected const string URI = '/punchout-gateway/oci/buyer-company';

    protected const string HEADER_LOCATION = 'Location';

    protected const array FORM_DATA = [
        'USERNAME' => 'buyer',
        'PASSWORD' => 'secret',
        'HOOK_URL' => 'https://eprocurement.example.com/oci/return',
    ];

    protected PunchoutGatewayGlueTester $tester;

    protected ?PunchoutOciLoginRequestTransfer $sentPunchoutOciLoginRequestTransfer = null;

    public function testGivenSuccessfulLoginWhenProcessingThenBrowserIsRedirectedToFrontendStartUrl(): void
    {
        // Arrange
        $processor = $this->createProcessor((new PunchoutSessionStartResponseTransfer())
            ->setIsSuccess(true)
            ->setRedirectUrl(static::REDIRECT_URL));

        // Act
        $response = $this->tester->processPostRequest($processor, $this->createRequest());

        // Assert
        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
        $this->assertSame(static::REDIRECT_URL, $response->headers->get(static::HEADER_LOCATION));
    }

    public function testGivenLoginRequestWhenProcessingThenClientGetsApiRequestWithFormFieldsAndPath(): void
    {
        // Arrange
        $processor = $this->createProcessor((new PunchoutSessionStartResponseTransfer())
            ->setIsSuccess(true)
            ->setRedirectUrl(static::REDIRECT_URL));

        // Act
        $this->tester->processPostRequest($processor, $this->createRequest());

        // Assert
        $this->assertTrue($this->sentPunchoutOciLoginRequestTransfer->getIsApiRequest());
        $this->assertSame(static::FORM_DATA, $this->sentPunchoutOciLoginRequestTransfer->getFormData());
        $this->assertSame(static::URI, $this->sentPunchoutOciLoginRequestTransfer->getRequestUrl());
        $this->assertSame(Request::METHOD_POST, $this->sentPunchoutOciLoginRequestTransfer->getFormMethod());
    }

    public function testGivenFailedLoginWhenProcessingThenEmptyUnauthorizedResponseIsReturned(): void
    {
        // Arrange
        $processor = $this->createProcessor((new PunchoutSessionStartResponseTransfer())->setIsSuccess(false));

        // Act
        $response = $this->tester->processPostRequest($processor, $this->createRequest());

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertSame('', $response->getContent());
    }

    public function testGivenSuccessfulLoginWithoutRedirectUrlWhenProcessingThenEmptyUnauthorizedResponseIsReturned(): void
    {
        // Arrange
        $processor = $this->createProcessor((new PunchoutSessionStartResponseTransfer())->setIsSuccess(true));

        // Act
        $response = $this->tester->processPostRequest($processor, $this->createRequest());

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertSame('', $response->getContent());
    }

    protected function createProcessor(
        PunchoutSessionStartResponseTransfer $punchoutSessionStartResponseTransfer,
    ): PunchoutOciLoginsStorefrontProcessor {
        $punchoutGatewayClientMock = $this->createMock(PunchoutGatewayClientInterface::class);
        $punchoutGatewayClientMock
            ->method('processPunchoutOciStartRequest')
            ->willReturnCallback(function (PunchoutOciLoginRequestTransfer $punchoutOciLoginRequestTransfer) use ($punchoutSessionStartResponseTransfer): PunchoutSessionStartResponseTransfer {
                $this->sentPunchoutOciLoginRequestTransfer = $punchoutOciLoginRequestTransfer;

                return $punchoutSessionStartResponseTransfer;
            });

        return new PunchoutOciLoginsStorefrontProcessor($punchoutGatewayClientMock);
    }

    protected function createRequest(): Request
    {
        return Request::create(static::URI, Request::METHOD_POST, static::FORM_DATA);
    }
}
