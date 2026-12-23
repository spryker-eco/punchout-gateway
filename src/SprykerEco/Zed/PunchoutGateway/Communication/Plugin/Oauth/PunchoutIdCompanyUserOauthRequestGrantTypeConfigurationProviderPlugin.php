<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Communication\Plugin\Oauth;

use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthGrantTypeConfigurationTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthRequestGrantTypeConfigurationProviderPluginInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use SprykerEco\Zed\PunchoutGateway\Business\League\Grant\PunchoutIdCompanyUserGrantType;

/**
 * @api
 *
 * @method \SprykerEco\Zed\PunchoutGateway\Business\PunchoutGatewayBusinessFactory getBusinessFactory()
 * @method \SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig getConfig()
 * @method \SprykerEco\Zed\PunchoutGateway\Business\PunchoutGatewayFacadeInterface getFacade()
 * @method \SprykerEco\Zed\PunchoutGateway\Communication\PunchoutGatewayCommunicationFactory getFactory()
 */
class PunchoutIdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin extends AbstractPlugin implements OauthRequestGrantTypeConfigurationProviderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Returns true only for the grant type `idCompanyUser` with `OauthRequestTransfer.idPunchoutSession` and a request of the Storefront API application.
     * - Must be registered before the core `idCompanyUser` grant type configuration provider plugin.
     *
     * @api
     */
    public function isApplicable(
        OauthRequestTransfer $oauthRequestTransfer,
        GlueAuthenticationRequestContextTransfer $glueAuthenticationRequestContextTransfer,
    ): bool {
        return $oauthRequestTransfer->getGrantType() === PunchoutGatewayConfig::GRANT_TYPE_ID_COMPANY_USER
            && $oauthRequestTransfer->getIdPunchoutSession() !== null
            && $glueAuthenticationRequestContextTransfer->getRequestApplication() === PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION;
    }

    /**
     * {@inheritDoc}
     * - Returns the configuration of the PunchOut `idCompanyUser` grant type.
     * - The grant issues an access token without a refresh token that expires at the end of the PunchOut session.
     *
     * @api
     */
    public function getGrantTypeConfiguration(): OauthGrantTypeConfigurationTransfer
    {
        return (new OauthGrantTypeConfigurationTransfer())
            ->setIdentifier(PunchoutGatewayConfig::GRANT_TYPE_ID_COMPANY_USER)
            ->setFullyQualifiedClassName(PunchoutIdCompanyUserGrantType::class);
    }
}
