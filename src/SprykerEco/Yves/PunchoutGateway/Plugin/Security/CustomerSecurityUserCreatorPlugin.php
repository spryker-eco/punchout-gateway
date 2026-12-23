<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Yves\PunchoutGateway\Plugin\Security;

use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Yves\Kernel\AbstractPlugin;
use SprykerEco\Yves\PunchoutGateway\Dependency\Plugin\PunchoutSecurityUserCreatorPluginInterface;
use SprykerShop\Yves\CustomerPage\Security\Customer;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @method \SprykerEco\Yves\PunchoutGateway\PunchoutGatewayFactory getFactory()
 */
class CustomerSecurityUserCreatorPlugin extends AbstractPlugin implements PunchoutSecurityUserCreatorPluginInterface
{
    /**
     * @uses \SprykerShop\Yves\CustomerPage\Expander\SecurityBuilderExpander::ROLE_NAME_USER
     */
    protected const string ROLE_NAME_USER = 'ROLE_USER';

    /**
     * {@inheritDoc}
     * - Creates the `CustomerPage` security user with the role `ROLE_USER` and an empty password.
     *
     * @api
     */
    public function createSecurityUser(CustomerTransfer $customerTransfer): UserInterface
    {
        return new Customer(
            $customerTransfer,
            $customerTransfer->getEmail(),
            '',
            [static::ROLE_NAME_USER],
        );
    }
}
