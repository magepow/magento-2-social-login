<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Api;

use Hybridauth\User\Profile;
use Magento\Customer\Api\Data\CustomerInterface;

/**
 * Resolves a social provider profile to a Magento customer.
 *
 * @api
 */
interface AccountResolverInterface
{
    /**
     * Resolve a provider profile to an existing or newly created customer.
     *
     * @param Profile $profile
     * @param string $code
     * @return CustomerInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Exception
     */
    public function resolve(Profile $profile, string $code): CustomerInterface;
}
