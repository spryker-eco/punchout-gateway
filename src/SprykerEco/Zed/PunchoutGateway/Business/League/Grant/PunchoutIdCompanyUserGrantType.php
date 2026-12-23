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
use League\OAuth2\Server\RequestEvent;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spryker\Zed\OauthCompanyUser\Business\League\Grant\IdCompanyUserGrantType;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig;

class PunchoutIdCompanyUserGrantType extends IdCompanyUserGrantType
{
    protected const string REQUEST_PARAMETER_SCOPE = 'scope';

    protected const string ERROR_HINT_PUNCHOUT_SESSION_ENDED = 'The PunchOut session has ended.';

    public function respondToAccessTokenRequest(
        ServerRequestInterface $request,
        ResponseTypeInterface $responseType,
        DateInterval $accessTokenTTL,
    ): ResponseTypeInterface {
        $client = $this->validateClient($request);
        $idPunchoutSession = (int)$this->getRequiredRequestParameter(SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_ID_PUNCHOUT_SESSION, $request);
        $punchoutExpiresAt = $this->getRequiredRequestParameter(SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT, $request);
        $this->assertPunchoutSessionNotEnded($punchoutExpiresAt);
        $scopes = $this->validateScopes($this->getRequestParameter(static::REQUEST_PARAMETER_SCOPE, $request, $this->defaultScope));
        $user = $this->validateUser($request, $client);

        $userIdentifier = $this->addPunchoutMarker($user->getIdentifier(), $idPunchoutSession, $punchoutExpiresAt);
        $finalizedScopes = $this->scopeRepository->finalizeScopes($scopes, $this->getIdentifier(), $client, $userIdentifier);
        $accessToken = $this->issueAccessToken($this->getCustomerTokenTtl(), $client, $userIdentifier, $finalizedScopes);

        $this->getEmitter()->emit($this->createRequestEvent(RequestEvent::ACCESS_TOKEN_ISSUED, $request));

        $responseType->setAccessToken($accessToken);

        return $responseType;
    }

    protected function getRequiredRequestParameter(string $parameter, ServerRequestInterface $request): string
    {
        $value = $this->getRequestParameter($parameter, $request);

        if ($value === null) {
            throw OAuthServerException::invalidRequest($parameter);
        }

        return $value;
    }

    protected function assertPunchoutSessionNotEnded(string $punchoutExpiresAt): void
    {
        $punchoutExpiresAtDateTime = DateTimeImmutable::createFromFormat(DATE_ATOM, $punchoutExpiresAt);

        if ($punchoutExpiresAtDateTime === false) {
            throw OAuthServerException::invalidRequest(SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT);
        }

        if ($punchoutExpiresAtDateTime->getTimestamp() <= time()) {
            throw OAuthServerException::invalidRequest(
                SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT,
                static::ERROR_HINT_PUNCHOUT_SESSION_ENDED,
            );
        }
    }

    protected function getCustomerTokenTtl(): DateInterval
    {
        return new DateInterval((new PunchoutGatewayConfig())->getStorefrontApiCustomerTokenTtl());
    }

    protected function addPunchoutMarker(string $userIdentifier, int $idPunchoutSession, string $punchoutExpiresAt): string
    {
        $userIdentifierData = (array)json_decode($userIdentifier, true, 512, JSON_THROW_ON_ERROR);
        $userIdentifierData[SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_ID_PUNCHOUT_SESSION] = $idPunchoutSession;
        $userIdentifierData[SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT] = $punchoutExpiresAt;

        return json_encode($userIdentifierData, JSON_THROW_ON_ERROR);
    }
}
