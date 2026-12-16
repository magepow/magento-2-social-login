<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\Customer;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;

/**
 * Logs a resolved customer into the storefront session.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class LoginService
{
    /**
     * Name of the cache session cookie removed after a successful login.
     */
    private const CACHE_SESSION_COOKIE = 'mage-cache-sessid';

    /**
     * @param Session $customerSession
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     */
    public function __construct(
        private readonly Session $customerSession,
        private readonly CookieManagerInterface $cookieManager,
        private readonly CookieMetadataFactory $cookieMetadataFactory
    ) {
    }

    /**
     * Log the customer in and refresh the private content cache.
     *
     * @param CustomerInterface $customer
     * @return void
     */
    public function login(CustomerInterface $customer): void
    {
        $this->customerSession->setCustomerDataAsLoggedIn($customer);
        $this->deleteCacheSessionCookie();
    }

    /**
     * Delete the cache session cookie so that private blocks are refreshed.
     *
     * @return void
     */
    private function deleteCacheSessionCookie(): void
    {
        if (!$this->cookieManager->getCookie(self::CACHE_SESSION_COOKIE)) {
            return;
        }

        $metadata = $this->cookieMetadataFactory->createCookieMetadata();
        $metadata->setPath('/');
        $this->cookieManager->deleteCookie(self::CACHE_SESSION_COOKIE, $metadata);
    }
}
