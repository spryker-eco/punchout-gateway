<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Glue\PunchoutGateway;

use Spryker\Glue\Kernel\AbstractBundleConfig;

class PunchoutGatewayConfig extends AbstractBundleConfig
{
    public const string RESOURCE_PUNCHOUT_SESSIONS = 'punchout-sessions';

    public const string RESPONSE_CODE_PUNCHOUT_SESSION_TOKEN_INVALID = '4801';

    public const string RESPONSE_DETAIL_PUNCHOUT_SESSION_TOKEN_INVALID = 'The PunchOut session token is not valid.';

    public const string RESPONSE_CODE_PUNCHOUT_CART_NOT_FOUND = '4802';

    public const string RESPONSE_DETAIL_PUNCHOUT_CART_NOT_FOUND = 'The cart was not found.';

    public const string RESPONSE_CODE_PUNCHOUT_CART_NOT_TRANSFERABLE = '4803';

    public const string RESPONSE_DETAIL_PUNCHOUT_CART_NOT_TRANSFERABLE = 'The cart is not a PunchOut cart, or its PunchOut protocol is not supported.';
}
