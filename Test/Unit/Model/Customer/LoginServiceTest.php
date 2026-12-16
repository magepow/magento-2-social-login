<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Model\Customer;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Stdlib\Cookie\CookieMetadata;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magepow\SocialLogin\Model\Customer\LoginService;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the customer login service.
 */
class LoginServiceTest extends TestCase
{
    /**
     * Verify that a successful login refreshes the private content cache.
     *
     * @return void
     */
    public function testLoginSetsCustomerAsLoggedInAndDeletesCacheCookie(): void
    {
        $customer = $this->createMock(CustomerInterface::class);
        $session = $this->createMock(Session::class);
        $cookieManager = $this->createMock(CookieManagerInterface::class);
        $metadataFactory = $this->createMock(CookieMetadataFactory::class);
        $metadata = $this->createMock(CookieMetadata::class);

        $session->expects($this->once())->method('setCustomerDataAsLoggedIn')->with($customer);
        $cookieManager->method('getCookie')->with('mage-cache-sessid')->willReturn('1');
        $metadataFactory->method('createCookieMetadata')->willReturn($metadata);
        $metadata->expects($this->once())->method('setPath')->with('/');
        $cookieManager->expects($this->once())->method('deleteCookie')->with('mage-cache-sessid', $metadata);

        $service = new LoginService($session, $cookieManager, $metadataFactory);
        $service->login($customer);
    }

    /**
     * Verify that no cookie is deleted when the cache cookie is absent.
     *
     * @return void
     */
    public function testLoginSkipsCookieDeletionWhenCookieIsAbsent(): void
    {
        $customer = $this->createMock(CustomerInterface::class);
        $session = $this->createMock(Session::class);
        $cookieManager = $this->createMock(CookieManagerInterface::class);
        $metadataFactory = $this->createMock(CookieMetadataFactory::class);

        $session->expects($this->once())->method('setCustomerDataAsLoggedIn')->with($customer);
        $cookieManager->method('getCookie')->with('mage-cache-sessid')->willReturn(null);
        $cookieManager->expects($this->never())->method('deleteCookie');
        $metadataFactory->expects($this->never())->method('createCookieMetadata');

        $service = new LoginService($session, $cookieManager, $metadataFactory);
        $service->login($customer);
    }
}
