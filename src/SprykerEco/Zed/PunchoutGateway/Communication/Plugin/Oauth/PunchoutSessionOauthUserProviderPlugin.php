<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Communication\Plugin\Oauth;

use Generated\Shared\Transfer\OauthUserTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthUserProviderPluginInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

/**
 * @api
 *
 * @method \SprykerEco\Zed\PunchoutGateway\Business\PunchoutGatewayBusinessFactory getBusinessFactory()
 * @method \SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig getConfig()
 * @method \SprykerEco\Zed\PunchoutGateway\Business\PunchoutGatewayFacadeInterface getFacade()
 * @method \SprykerEco\Zed\PunchoutGateway\Communication\PunchoutGatewayCommunicationFactory getFactory()
 */
class PunchoutSessionOauthUserProviderPlugin extends AbstractPlugin implements OauthUserProviderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Returns true for the grant type `punchout_session`.
     *
     * @api
     */
    public function accept(OauthUserTransfer $oauthUserTransfer): bool
    {
        return $oauthUserTransfer->getGrantType() === PunchoutGatewayConfig::GRANT_TYPE_PUNCHOUT_SESSION;
    }

    /**
     * {@inheritDoc}
     * - Consumes `OauthUserTransfer.punchoutSessionToken`. Returns isSuccess=false when the token is not consumed.
     * - Builds the customer user identifier with `OauthCustomerConnectorFacade::getCustomerImpersonationOauthUser()`.
     * - Adds the PunchOut session ID and the end of the PunchOut session to the user identifier.
     *
     * @api
     */
    public function getUser(OauthUserTransfer $oauthUserTransfer): OauthUserTransfer
    {
        return $this->getBusinessFactory()
            ->createPunchoutSessionOauthUserProvider()
            ->getOauthUser($oauthUserTransfer);
    }
}
