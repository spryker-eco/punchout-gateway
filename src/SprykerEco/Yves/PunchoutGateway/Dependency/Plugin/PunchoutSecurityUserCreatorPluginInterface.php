<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Yves\PunchoutGateway\Dependency\Plugin;

use Generated\Shared\Transfer\CustomerTransfer;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Creates the Yves security user of the PunchOut customer at session start.
 *
 * @api
 */
interface PunchoutSecurityUserCreatorPluginInterface
{
    /**
     * Specification:
     * - Creates the security user of the customer for the Yves customer firewall.
     * - Returns the security user with the roles of a logged-in customer.
     *
     * @api
     */
    public function createSecurityUser(CustomerTransfer $customerTransfer): UserInterface;
}
