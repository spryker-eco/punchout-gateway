<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Client\PunchoutGateway\Plugin\Oauth;

use Generated\Shared\Transfer\OauthRequestTransfer;
use Spryker\Client\Kernel\AbstractFactory;
use Spryker\Client\Kernel\AbstractPlugin;
use Spryker\Client\OauthExtension\Dependency\Plugin\OauthRequestExpanderPluginInterface;

/**
 * @method \SprykerEco\Client\PunchoutGateway\PunchoutGatewayFactory getFactory()
 */
class PunchoutCompanyUserOauthRequestExpanderPlugin extends AbstractPlugin implements OauthRequestExpanderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Expands only when `OauthRequestTransfer.grantType` is `idCompanyUser` and `OauthRequestTransfer.identityClaims` contains `punchout_expires_at`.
     * - Expands the `idCompanyUser` request of a PunchOut token with the end of the PunchOut session and the Storefront API request context.
     *
     * @api
     */
    public function expand(OauthRequestTransfer $oauthRequestTransfer): OauthRequestTransfer
    {
        return $this->getFactory()
            ->createCompanyUserOauthRequestExpander()
            ->expand($oauthRequestTransfer);
    }
}
