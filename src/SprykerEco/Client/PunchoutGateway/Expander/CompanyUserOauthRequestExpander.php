<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Client\PunchoutGateway\Expander;

use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

class CompanyUserOauthRequestExpander implements CompanyUserOauthRequestExpanderInterface
{
    public function expand(OauthRequestTransfer $oauthRequestTransfer): OauthRequestTransfer
    {
        if ($oauthRequestTransfer->getGrantType() !== PunchoutGatewayConfig::GRANT_TYPE_ID_COMPANY_USER) {
            return $oauthRequestTransfer;
        }

        $identityClaims = $oauthRequestTransfer->getIdentityClaims();

        if (!isset($identityClaims[PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_ID_PUNCHOUT_SESSION])) {
            return $oauthRequestTransfer;
        }

        return $oauthRequestTransfer
            ->setIdPunchoutSession((int)$identityClaims[PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_ID_PUNCHOUT_SESSION])
            ->setPunchoutExpiresAt($identityClaims[PunchoutGatewayConfig::OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT] ?? null)
            ->setGlueAuthenticationRequestContext(
                (new GlueAuthenticationRequestContextTransfer())
                    ->setRequestApplication(PunchoutGatewayConfig::GLUE_STOREFRONT_API_APPLICATION),
            );
    }
}
