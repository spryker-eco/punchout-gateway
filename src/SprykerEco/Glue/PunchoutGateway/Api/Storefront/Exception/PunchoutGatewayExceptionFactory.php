<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway\Api\Storefront\Exception;

use Spryker\ApiPlatform\Exception\GlueApiException;
use SprykerEco\Glue\PunchoutGateway\PunchoutGatewayConfig;
use Symfony\Component\HttpFoundation\Response;

class PunchoutGatewayExceptionFactory
{
    public function createPunchoutSessionTokenInvalidException(): GlueApiException
    {
        return new GlueApiException(
            Response::HTTP_UNAUTHORIZED,
            PunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_SESSION_TOKEN_INVALID,
            PunchoutGatewayConfig::RESPONSE_DETAIL_PUNCHOUT_SESSION_TOKEN_INVALID,
        );
    }

    public function createPunchoutCartNotFoundException(): GlueApiException
    {
        return new GlueApiException(
            Response::HTTP_NOT_FOUND,
            PunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_CART_NOT_FOUND,
            PunchoutGatewayConfig::RESPONSE_DETAIL_PUNCHOUT_CART_NOT_FOUND,
        );
    }

    public function createPunchoutCartNotTransferableException(): GlueApiException
    {
        return new GlueApiException(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            PunchoutGatewayConfig::RESPONSE_CODE_PUNCHOUT_CART_NOT_TRANSFERABLE,
            PunchoutGatewayConfig::RESPONSE_DETAIL_PUNCHOUT_CART_NOT_TRANSFERABLE,
        );
    }
}
