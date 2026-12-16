<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Api;

use Hybridauth\User\Profile;
use Magepow\SocialLogin\Model\Hybridauth\RedirectException;

/**
 * Authenticates a customer against a social login provider.
 *
 * @api
 */
interface SocialAuthenticatorInterface
{
    /**
     * Start or finish the provider authorization flow.
     *
     * @param string $code
     * @return Profile
     * @throws RedirectException When the customer must visit the provider.
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Exception
     */
    public function authenticate(string $code): Profile;
}
