<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Client\PunchoutGateway;

use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\PunchoutCxmlSetupRequestTransfer;
use Generated\Shared\Transfer\PunchoutOciLoginRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartRequestTransfer;
use Generated\Shared\Transfer\PunchoutSessionStartResponseTransfer;
use Generated\Shared\Transfer\PunchoutSetupResponseTransfer;

interface PunchoutGatewayClientInterface
{
    /**
     * Specification:
     * - Sends the PunchOut setup request to Zed for processing.
     * - Returns the PunchOut setup response with XML and status information.
     *
     * @api
     */
    public function processPunchoutCxmlSetupRequest(
        PunchoutCxmlSetupRequestTransfer $punchoutSetupRequestTransfer,
    ): PunchoutSetupResponseTransfer;

    /**
     * Specification:
     * - Validates the PunchOut session token via Zed.
     * - Returns customer and store data for session login.
     * - Returns isSuccess=false if token is invalid, expired, or connection inactive.
     *
     * @api
     */
    public function startPunchoutCxmlSession(
        PunchoutSessionStartRequestTransfer $sessionStartRequestTransfer,
    ): PunchoutSessionStartResponseTransfer;

    /**
     * Specification:
     * - Sends the OCI login request to Zed for processing.
     * - Returns the PunchOut setup response with redirect URL.
     *
     * @api
     */
    public function processPunchoutOciStartRequest(
        PunchoutOciLoginRequestTransfer $punchoutOciLoginRequestTransfer,
    ): PunchoutSessionStartResponseTransfer;

    /**
     * Specification:
     * - Makes a Zed request.
     * - Returns the PunchOut session context of a valid token. See `PunchoutGatewayFacadeInterface::getPunchoutSessionByToken()`.
     *
     * @api
     */
    public function getPunchoutSessionByToken(
        PunchoutSessionStartRequestTransfer $punchoutSessionStartRequestTransfer,
    ): PunchoutSessionStartResponseTransfer;

    /**
     * Specification:
     * - Does not make a Zed request.
     * - Does nothing when `OauthRequestTransfer.grantType` is not `idCompanyUser`.
     * - Does nothing when `OauthRequestTransfer.identityClaims` has no `id_punchout_session`.
     * - Copies `id_punchout_session` and `punchout_expires_at` from the claims to `idPunchoutSession` and `punchoutExpiresAt`.
     * - Sets `glueAuthenticationRequestContext.requestApplication` to `GLUE_STOREFRONT_API_APPLICATION`.
     * - Returns the expanded `OauthRequestTransfer`.
     *
     * @api
     */
    public function expandCompanyUserOauthRequest(OauthRequestTransfer $oauthRequestTransfer): OauthRequestTransfer;
}
