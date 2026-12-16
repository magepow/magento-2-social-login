<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Model\Customer;

use Hybridauth\User\Profile;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Customer\Model\AccountManagement;
use Magento\Customer\Model\EmailNotificationInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Math\Random;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magepow\SocialLogin\Api\ConfigurationInterface;
use Magepow\SocialLogin\Model\Customer\AccountManager;
use Magepow\SocialLogin\Api\ProviderRegistryInterface;
use Magepow\SocialLogin\Api\SocialIdentityRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests for the social profile to customer resolver.
 *
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 */
class AccountManagerTest extends TestCase
{
    /**
     * @var ConfigurationInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $config;

    /**
     * @var ProviderRegistryInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $registry;

    /**
     * @var SocialIdentityRepositoryInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $socialResource;

    /**
     * @var CustomerRepositoryInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $customerRepository;

    /**
     * @var CustomerInterfaceFactory|\PHPUnit\Framework\MockObject\MockObject
     */
    private $customerDataFactory;

    /**
     * @var StoreManagerInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $storeManager;

    /**
     * @var Store|\PHPUnit\Framework\MockObject\MockObject
     */
    private $store;

    /**
     * @var GroupManagementInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $groupManagement;

    /**
     * @var AccountManagement|\PHPUnit\Framework\MockObject\MockObject
     */
    private $accountManagement;

    /**
     * @var EmailNotificationInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $emailNotification;

    /**
     * @var Random|\PHPUnit\Framework\MockObject\MockObject
     */
    private $random;

    /**
     * @var AccountManager
     */
    private $accountManager;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->config = $this->createMock(ConfigurationInterface::class);
        $this->registry = $this->createMock(ProviderRegistryInterface::class);
        $this->socialResource = $this->createMock(SocialIdentityRepositoryInterface::class);
        $this->customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $this->customerDataFactory = $this->createMock(CustomerInterfaceFactory::class);
        $this->storeManager = $this->createMock(StoreManagerInterface::class);
        $this->groupManagement = $this->createMock(GroupManagementInterface::class);
        $this->accountManagement = $this->createMock(AccountManagement::class);
        $this->emailNotification = $this->createMock(EmailNotificationInterface::class);
        $this->random = $this->createMock(Random::class);

        $this->store = $this->createMock(Store::class);
        $this->store->method('getId')->willReturn(1);
        $this->store->method('getWebsiteId')->willReturn(1);
        $this->store->method('getName')->willReturn('Default Store View');
        $this->storeManager->method('getStore')->willReturn($this->store);

        $group = $this->createMock(GroupInterface::class);
        $group->method('getId')->willReturn(1);
        $this->groupManagement->method('getDefaultGroup')->willReturn($group);

        $this->registry->method('get')->willReturn(
            [
                'code' => 'google',
                'label' => 'Google',
                'adapter' => \Hybridauth\Provider\Google::class,
                'scope' => 'openid email profile',
                'sort_order' => 10,
                'trust_email' => false,
            ]
        );

        $this->accountManager = new AccountManager(
            $this->config,
            $this->registry,
            $this->socialResource,
            $this->customerRepository,
            $this->customerDataFactory,
            $this->storeManager,
            $this->random,
            $this->groupManagement,
            $this->accountManagement,
            $this->emailNotification,
            $this->createMock(LoggerInterface::class)
        );
    }

    /**
     * Verify that a profile without an identifier is rejected.
     *
     * @return void
     */
    public function testResolveRejectsMissingIdentifier(): void
    {
        $profile = new Profile();
        /** @phpstan-ignore assign.propertyType */
        $profile->identifier = '';

        $this->expectException(LocalizedException::class);

        $this->accountManager->resolve($profile, 'google');
    }

    /**
     * Verify that an unverified email address never links an existing account.
     *
     * @return void
     */
    public function testResolveRefusesToLinkUnverifiedEmail(): void
    {
        $profile = new Profile();
        /** @phpstan-ignore assign.propertyType */
        $profile->identifier = 'provider-id';
        $profile->email = 'customer@example.com';
        $profile->emailVerified = null;

        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn(5);

        $this->socialResource->method('getCustomerIdByIdentifier')->willReturn(null);
        $this->customerRepository->method('get')->willReturn($customer);
        $this->socialResource->expects($this->never())->method('link');

        $this->expectException(LocalizedException::class);

        $this->accountManager->resolve($profile, 'google');
    }

    /**
     * Verify that a verified email address links the existing account.
     *
     * @return void
     */
    public function testResolveLinksCustomerWithVerifiedEmail(): void
    {
        $profile = new Profile();
        /** @phpstan-ignore assign.propertyType */
        $profile->identifier = 'provider-id';
        $profile->email = 'customer@example.com';
        $profile->emailVerified = 'customer@example.com';

        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn(5);

        $this->socialResource->method('getCustomerIdByIdentifier')->willReturn(null);
        $this->customerRepository->method('get')->willReturn($customer);
        $this->socialResource->expects($this->once())
            ->method('link')
            ->with('provider-id', 5, 'google', false);

        $this->assertSame($customer, $this->accountManager->resolve($profile, 'google'));
    }

    /**
     * Verify that an existing provider relation is reused.
     *
     * @return void
     */
    public function testResolveReturnsLinkedCustomer(): void
    {
        $profile = new Profile();
        /** @phpstan-ignore assign.propertyType */
        $profile->identifier = 'provider-id';

        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn(5);

        $this->socialResource->method('getCustomerIdByIdentifier')->willReturn(5);
        $this->customerRepository->method('getById')->with(5)->willReturn($customer);
        $this->socialResource->expects($this->never())->method('link');

        $this->assertSame($customer, $this->accountManager->resolve($profile, 'google'));
    }

    /**
     * Verify that account creation is refused when it is disabled.
     *
     * @return void
     */
    public function testResolveRefusesToCreateWhenDisabled(): void
    {
        $profile = new Profile();
        /** @phpstan-ignore assign.propertyType */
        $profile->identifier = 'provider-id';
        $profile->email = 'new@example.com';
        $profile->emailVerified = 'new@example.com';

        $this->socialResource->method('getCustomerIdByIdentifier')->willReturn(null);
        $this->customerRepository->method('get')
            ->willThrowException(new NoSuchEntityException());
        $this->config->method('isAutoCreateCustomerEnabled')->willReturn(false);

        $this->expectException(LocalizedException::class);

        $this->accountManager->resolve($profile, 'google');
    }

    /**
     * Verify that a new customer is created and linked.
     *
     * @return void
     */
    public function testResolveCreatesAndLinksCustomer(): void
    {
        $profile = new Profile();
        /** @phpstan-ignore assign.propertyType */
        $profile->identifier = 'provider-id';
        $profile->email = 'new@example.com';
        $profile->emailVerified = 'new@example.com';
        $profile->firstName = 'Jane';
        $profile->lastName = 'Doe';

        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('setFirstname')->willReturnSelf();
        $customer->method('setLastname')->willReturnSelf();
        $customer->method('setEmail')->willReturnSelf();
        $customer->method('setStoreId')->willReturnSelf();
        $customer->method('setWebsiteId')->willReturnSelf();
        $customer->method('setGroupId')->willReturnSelf();
        $customer->method('setCreatedIn')->willReturnSelf();
        $customer->method('getId')->willReturn(9);

        $this->socialResource->method('getCustomerIdByIdentifier')->willReturn(null);
        $this->customerRepository->method('get')
            ->willThrowException(new NoSuchEntityException());
        $this->customerRepository->method('save')->willReturn($customer);
        $this->customerDataFactory->method('create')->willReturn($customer);
        $this->config->method('isAutoCreateCustomerEnabled')->willReturn(true);
        $this->config->method('isWelcomeEmailEnabled')->willReturn(false);

        $this->socialResource->expects($this->once())
            ->method('link')
            ->with('provider-id', 9, 'google', false);

        $this->assertSame($customer, $this->accountManager->resolve($profile, 'google'));
    }

    /**
     * Verify that a placeholder email address is rejected unless it is allowed.
     *
     * @return void
     */
    public function testResolveRejectsMissingEmailWhenPlaceholderIsDisabled(): void
    {
        $profile = new Profile();
        /** @phpstan-ignore assign.propertyType */
        $profile->identifier = 'provider-id';
        $profile->email = '';

        $this->socialResource->method('getCustomerIdByIdentifier')->willReturn(null);
        $this->config->method('isSyntheticEmailEnabled')->willReturn(false);

        $this->expectException(LocalizedException::class);

        $this->accountManager->resolve($profile, 'google');
    }

    /**
     * Verify that the welcome email is sent with a password setup token.
     *
     * @return void
     */
    public function testResolveSendsWelcomeEmailWhenEnabled(): void
    {
        $profile = new Profile();
        /** @phpstan-ignore assign.propertyType */
        $profile->identifier = 'provider-id';
        $profile->email = 'new@example.com';
        $profile->emailVerified = 'new@example.com';
        $profile->firstName = 'Jane';
        $profile->lastName = 'Doe';

        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('setFirstname')->willReturnSelf();
        $customer->method('setLastname')->willReturnSelf();
        $customer->method('setEmail')->willReturnSelf();
        $customer->method('setStoreId')->willReturnSelf();
        $customer->method('setWebsiteId')->willReturnSelf();
        $customer->method('setGroupId')->willReturnSelf();
        $customer->method('setCreatedIn')->willReturnSelf();
        $customer->method('getId')->willReturn(9);

        $this->socialResource->method('getCustomerIdByIdentifier')->willReturn(null);
        $this->customerRepository->method('get')
            ->willThrowException(new NoSuchEntityException());
        $this->customerRepository->method('save')->willReturn($customer);
        $this->customerDataFactory->method('create')->willReturn($customer);
        $this->config->method('isAutoCreateCustomerEnabled')->willReturn(true);
        $this->config->method('isWelcomeEmailEnabled')->willReturn(true);
        $this->random->method('getUniqueHash')->willReturn('reset-token');

        $this->accountManagement->expects($this->once())
            ->method('changeResetPasswordLinkToken')
            ->with($customer, 'reset-token')
            ->willReturn(true);
        $this->emailNotification->expects($this->once())
            ->method('newAccount')
            ->with($customer, EmailNotificationInterface::NEW_ACCOUNT_EMAIL_REGISTERED_NO_PASSWORD);

        $this->socialResource->expects($this->once())
            ->method('link')
            ->with('provider-id', 9, 'google', true);

        $this->assertSame($customer, $this->accountManager->resolve($profile, 'google'));
    }
}
