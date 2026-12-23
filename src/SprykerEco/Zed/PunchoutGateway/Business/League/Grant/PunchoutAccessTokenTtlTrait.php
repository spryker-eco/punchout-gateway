<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\League\Grant;

use DateInterval;
use DateTimeImmutable;
use League\OAuth2\Server\Exception\OAuthServerException;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;

trait PunchoutAccessTokenTtlTrait
{
    protected const string ERROR_HINT_PUNCHOUT_SESSION_ENDED = 'The PunchOut session has ended.';

    protected function createPunchoutAccessTokenTtl(string $punchoutExpiresAt): DateInterval
    {
        $punchoutExpiresAtDateTime = DateTimeImmutable::createFromFormat(DATE_ATOM, $punchoutExpiresAt);

        if ($punchoutExpiresAtDateTime === false) {
            throw OAuthServerException::invalidRequest(SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT);
        }

        $remainingSeconds = $punchoutExpiresAtDateTime->getTimestamp() - time();

        if ($remainingSeconds <= 0) {
            throw OAuthServerException::invalidRequest(
                SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT,
                static::ERROR_HINT_PUNCHOUT_SESSION_ENDED,
            );
        }

        return new DateInterval(sprintf('PT%dS', $remainingSeconds));
    }
}
