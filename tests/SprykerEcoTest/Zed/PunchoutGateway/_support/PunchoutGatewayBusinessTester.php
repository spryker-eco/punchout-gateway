<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEcoTest\Zed\PunchoutGateway;

use Codeception\Actor;
use DateTime;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\OauthAccessTokenValidationRequestTransfer;
use Generated\Shared\Transfer\OauthClientTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Orm\Zed\PunchoutGateway\Persistence\SpyPunchoutSessionQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method \SprykerEco\Zed\PunchoutGateway\Business\PunchoutGatewayBusinessFactory getFactory()
 * @method \SprykerEco\Zed\PunchoutGateway\Business\PunchoutGatewayFacadeInterface getFacade()
 * @SuppressWarnings(PHPMD)
 */
class PunchoutGatewayBusinessTester extends Actor
{
    use _generated\PunchoutGatewayBusinessTesterActions;

    public const string FRONTEND_START_URL = 'https://frontend.example.com/punchout';

    public const string OAUTH_CLIENT_SECRET = 'punchout-test-secret';

    public const int CUSTOMER_TOKEN_TTL_IN_SECONDS = 3600;

    protected const string OAUTH_CLIENT_NAME = 'PunchOut test client';

    protected const string TOKEN_TYPE_BEARER = 'Bearer';

    protected const string COMPANY_STATUS_APPROVED = 'approved';

    /**
     * @param array<string, mixed> $connectionSeed
     * @param array<string, mixed> $sessionSeed
     */
    public function haveStorefrontApiPunchoutSession(array $connectionSeed = [], array $sessionSeed = []): PunchoutSessionTransfer
    {
        $storeTransfer = $this->getLocator()->store()->facade()->getAllStores()[0];
        $customerTransfer = $this->haveConfirmedCustomer(['storeName' => $storeTransfer->getName()]);
        $connectionTransfer = $this->havePunchoutConnection(array_merge([
            'fk_store' => $storeTransfer->getIdStore(),
            'protocol_type' => PunchoutGatewayConfig::PROTOCOL_TYPE_CXML,
            'is_api' => true,
            'frontend_start_url' => static::FRONTEND_START_URL,
        ], $connectionSeed));
        $quoteTransfer = $this->getLocator()->quote()->facade()->createQuote(
            (new QuoteTransfer())
                ->setName(uniqid('punchout_'))
                ->setCustomer($customerTransfer)
                ->setStore($storeTransfer)
                ->setCurrency($this->getLocator()->currency()->facade()->fromIsoCode('EUR')),
        )->getQuoteTransferOrFail();

        return $this->havePunchoutSession(array_merge([
            'fk_punchout_connection' => $connectionTransfer->getIdPunchoutConnection(),
            'fk_customer' => $customerTransfer->getIdCustomer(),
            'fk_quote' => $quoteTransfer->getIdQuote(),
        ], $sessionSeed));
    }

    public function isPunchoutSessionTokenValid(string $sessionToken): bool
    {
        return SpyPunchoutSessionQuery::create()
            ->filterBySessionToken($sessionToken)
            ->filterByValidTo(new DateTime(), Criteria::GREATER_THAN)
            ->exists();
    }

    public function haveOauthClient(): string
    {
        return $this->getLocator()->oauth()->facade()->saveClient(
            (new OauthClientTransfer())
                ->setIdentifier(uniqid('punchout-test-client-'))
                ->setName(static::OAUTH_CLIENT_NAME)
                ->setSecret(password_hash(static::OAUTH_CLIENT_SECRET, PASSWORD_BCRYPT))
                ->setIsConfidential(true),
        )->getIdentifierOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function decodeUserIdentifier(OauthResponseTransfer $oauthResponseTransfer): array
    {
        $validationResponseTransfer = $this->getLocator()->oauth()->facade()->validateAccessToken(
            (new OauthAccessTokenValidationRequestTransfer())
                ->setAccessToken($oauthResponseTransfer->getAccessToken())
                ->setType(static::TOKEN_TYPE_BEARER),
        );

        return json_decode((string)$validationResponseTransfer->getOauthUserId(), true);
    }

    public function haveCompanyUserOfCustomer(CustomerTransfer $customerTransfer, bool $isActive = true): CompanyUserTransfer
    {
        $companyTransfer = $this->haveCompany([
            CompanyTransfer::IS_ACTIVE => true,
            CompanyTransfer::STATUS => static::COMPANY_STATUS_APPROVED,
        ]);

        return $this->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompany(),
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::IS_ACTIVE => $isActive,
        ]);
    }
}
