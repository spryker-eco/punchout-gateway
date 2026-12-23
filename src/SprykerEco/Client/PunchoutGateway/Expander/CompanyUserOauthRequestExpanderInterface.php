<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Client\PunchoutGateway\Expander;

use Generated\Shared\Transfer\OauthRequestTransfer;

interface CompanyUserOauthRequestExpanderInterface
{
    public function expand(OauthRequestTransfer $oauthRequestTransfer): OauthRequestTransfer;
}
