<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\League\Grant;

use DateInterval;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Grant\AbstractGrant;
use League\OAuth2\Server\RequestEvent;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig as SharedPunchoutGatewayConfig;

/**
 * @property \Spryker\Zed\Oauth\Business\Model\League\Repositories\UserRepositoryInterface $userRepository
 */
class PunchoutSessionGrantType extends AbstractGrant implements GrantTypeInterface
{
    use PunchoutAccessTokenTtlTrait;

    protected const string REQUEST_PARAMETER_PUNCHOUT_SESSION_TOKEN = 'punchout_session_token';

    protected const string REQUEST_PARAMETER_SCOPE = 'scope';

    public function getIdentifier(): string
    {
        return SharedPunchoutGatewayConfig::GRANT_TYPE_PUNCHOUT_SESSION;
    }

    public function respondToAccessTokenRequest(
        ServerRequestInterface $request,
        ResponseTypeInterface $responseType,
        DateInterval $accessTokenTTL,
    ): ResponseTypeInterface {
        $client = $this->validateClient($request);
        $scopes = $this->validateScopes($this->getRequestParameter(static::REQUEST_PARAMETER_SCOPE, $request, $this->defaultScope));
        $user = $this->validateUser($request, $client);

        $finalizedScopes = $this->scopeRepository->finalizeScopes($scopes, $this->getIdentifier(), $client, $user->getIdentifier());
        $accessToken = $this->issueAccessToken(
            $this->createPunchoutAccessTokenTtl($this->getPunchoutExpiresAt($user->getIdentifier())),
            $client,
            $user->getIdentifier(),
            $finalizedScopes,
        );

        $this->getEmitter()->emit(new RequestEvent(RequestEvent::ACCESS_TOKEN_ISSUED, $request));

        $responseType->setAccessToken($accessToken);

        return $responseType;
    }

    protected function validateUser(ServerRequestInterface $request, ClientEntityInterface $clientEntity): UserEntityInterface
    {
        if ($this->getRequestParameter(static::REQUEST_PARAMETER_PUNCHOUT_SESSION_TOKEN, $request) === null) {
            throw OAuthServerException::invalidRequest(static::REQUEST_PARAMETER_PUNCHOUT_SESSION_TOKEN);
        }

        $userEntity = $this->userRepository->getUserEntityByRequest(
            (array)$request->getParsedBody(),
            $this->getIdentifier(),
            $clientEntity,
        );

        if ($userEntity === null) {
            $this->getEmitter()->emit(new RequestEvent(RequestEvent::USER_AUTHENTICATION_FAILED, $request));

            throw OAuthServerException::invalidCredentials();
        }

        return $userEntity;
    }

    protected function getPunchoutExpiresAt(string $userIdentifier): string
    {
        $userIdentifierData = (array)json_decode($userIdentifier, true, 512, JSON_THROW_ON_ERROR);

        return (string)($userIdentifierData[SharedPunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT] ?? '');
    }
}
