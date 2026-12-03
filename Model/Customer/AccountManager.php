<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\Customer;

use Hybridauth\User\Profile;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Customer\Model\AccountManagement;
use Magento\Customer\Model\EmailNotificationInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Math\Random;
use Magento\Store\Model\StoreManagerInterface;
use Magepow\SocialLogin\Model\Config;
use Magepow\SocialLogin\Model\Provider\Registry;
use Magepow\SocialLogin\Model\ResourceModel\Social as SocialResource;
use Psr\Log\LoggerInterface;

/**
 * Resolves a social provider profile to a Magento customer.
 */
class AccountManager
{
    /**
     * Domain used for generated placeholder email addresses.
     *
     * example.com is reserved by RFC 2606 and cannot receive mail.
     */
    private const SYNTHETIC_EMAIL_DOMAIN = 'example.com';

    /**
     * @var Config
     */
    private $config;

    /**
     * @var Registry
     */
    private $registry;

    /**
     * @var SocialResource
     */
    private $socialResource;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var CustomerInterfaceFactory
     */
    private $customerDataFactory;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var Random
     */
    private $random;

    /**
     * @var GroupManagementInterface
     */
    private $groupManagement;

    /**
     * @var AccountManagement
     */
    private $accountManagement;

    /**
     * @var EmailNotificationInterface
     */
    private $emailNotification;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param Config $config
     * @param Registry $registry
     * @param SocialResource $socialResource
     * @param CustomerRepositoryInterface $customerRepository
     * @param CustomerInterfaceFactory $customerDataFactory
     * @param StoreManagerInterface $storeManager
     * @param Random $random
     * @param GroupManagementInterface $groupManagement
     * @param AccountManagement $accountManagement
     * @param EmailNotificationInterface $emailNotification
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        Registry $registry,
        SocialResource $socialResource,
        CustomerRepositoryInterface $customerRepository,
        CustomerInterfaceFactory $customerDataFactory,
        StoreManagerInterface $storeManager,
        Random $random,
        GroupManagementInterface $groupManagement,
        AccountManagement $accountManagement,
        EmailNotificationInterface $emailNotification,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->registry = $registry;
        $this->socialResource = $socialResource;
        $this->customerRepository = $customerRepository;
        $this->customerDataFactory = $customerDataFactory;
        $this->storeManager = $storeManager;
        $this->random = $random;
        $this->groupManagement = $groupManagement;
        $this->accountManagement = $accountManagement;
        $this->emailNotification = $emailNotification;
        $this->logger = $logger;
    }

    /**
     * Resolve a provider profile to an existing or newly created customer.
     *
     * @param Profile $profile
     * @param string $code
     * @return CustomerInterface
     * @throws LocalizedException
     */
    public function resolve(Profile $profile, string $code): CustomerInterface
    {
        $provider = $this->registry->get($code);
        $identifier = trim((string)$profile->identifier);

        if ($identifier === '') {
            throw new LocalizedException(
                __('The social network did not return an account identifier.')
            );
        }

        $customer = $this->getLinkedCustomer($identifier, $code);
        if ($customer !== null) {
            return $customer;
        }

        $store = $this->storeManager->getStore();
        $websiteId = (int)$store->getWebsiteId();
        $email = $this->resolveEmail($profile, $identifier, $code);

        if ($email === '') {
            throw new LocalizedException(
                __(
                    'The social network did not share an email address. Add one to your %1 account and try again.',
                    $provider['label']
                )
            );
        }

        $existingCustomer = $this->findCustomerByEmail($email, $websiteId);
        if ($existingCustomer !== null) {
            $this->assertEmailVerified($profile, $provider);

            $this->socialResource->link(
                $identifier,
                (int)$existingCustomer->getId(),
                $code,
                false
            );

            $this->logger->info(
                'Linked a social provider to an existing customer.',
                ['provider' => $code, 'customer_id' => $existingCustomer->getId()]
            );

            return $existingCustomer;
        }

        if (!$this->config->isAutoCreateCustomerEnabled()) {
            throw new LocalizedException(
                __('Account creation is disabled. Please sign in with your email address.')
            );
        }

        return $this->createCustomer($profile, $provider, $email, $identifier, $websiteId);
    }

    /**
     * Retrieve the customer linked to a provider identity.
     *
     * A stale relation whose customer no longer exists is removed before the
     * lookup continues with a regular account match.
     *
     * @param string $identifier
     * @param string $code
     * @return CustomerInterface|null
     */
    private function getLinkedCustomer(string $identifier, string $code): ?CustomerInterface
    {
        $customerId = $this->socialResource->getCustomerIdByIdentifier($identifier, $code);
        if ($customerId === null) {
            return null;
        }

        try {
            return $this->customerRepository->getById($customerId);
        } catch (NoSuchEntityException $exception) {
            $this->logger->warning(
                'Removed a social login relation pointing to a missing customer.',
                ['provider' => $code, 'customer_id' => $customerId]
            );
            $this->socialResource->unlinkByCustomerId($customerId);

            return null;
        }
    }

    /**
     * Find a customer by email address.
     *
     * @param string $email
     * @param int $websiteId
     * @return CustomerInterface|null
     */
    private function findCustomerByEmail(string $email, int $websiteId): ?CustomerInterface
    {
        try {
            return $this->customerRepository->get($email, $websiteId);
        } catch (NoSuchEntityException $exception) {
            return null;
        }
    }

    /**
     * Create a customer from a provider profile and link the identity.
     *
     * @param Profile $profile
     * @param array<string, mixed> $provider
     * @param string $email
     * @param string $identifier
     * @param int $websiteId
     * @return CustomerInterface
     * @throws LocalizedException
     */
    private function createCustomer(
        Profile $profile,
        array $provider,
        string $email,
        string $identifier,
        int $websiteId
    ): CustomerInterface {
        [$firstName, $lastName] = $this->resolveName($profile, $provider['label']);
        $store = $this->storeManager->getStore();

        /** @var CustomerInterface $customer */
        $customer = $this->customerDataFactory->create();
        $customer->setFirstname($firstName)
            ->setLastname($lastName)
            ->setEmail($email)
            ->setStoreId((int)$store->getId())
            ->setWebsiteId($websiteId)
            ->setGroupId((int)$this->groupManagement->getDefaultGroup((int)$store->getId())->getId())
            ->setCreatedIn($store->getName());

        try {
            $customer = $this->customerRepository->save($customer);

            $welcomeEmailEnabled = $this->config->isWelcomeEmailEnabled();
            if ($welcomeEmailEnabled) {
                $this->sendWelcomeEmail($customer);
            }

            $this->socialResource->link(
                $identifier,
                (int)$customer->getId(),
                $provider['code'],
                $welcomeEmailEnabled
            );
        } catch (AlreadyExistsException $exception) {
            throw new LocalizedException(
                __('A customer with the same email address already exists.'),
                $exception
            );
        } catch (\Exception $exception) {
            $this->deleteIncompleteCustomer($customer);
            $this->logger->error(
                'Unable to create a customer from a social profile.',
                ['provider' => $provider['code'], 'exception' => $exception]
            );

            throw new LocalizedException(
                __('Unable to create a customer account. Please try again.'),
                $exception
            );
        }

        return $customer;
    }

    /**
     * Send the welcome email that lets the customer set a password.
     *
     * A mail transport failure must not remove a customer account that was
     * created successfully, so the error is logged and the flow continues.
     *
     * @param CustomerInterface $customer
     * @return void
     */
    private function sendWelcomeEmail(CustomerInterface $customer): void
    {
        try {
            // AccountManagementInterface does not expose the reset token
            // method, so the concrete service is used to build the link.
            $this->accountManagement->changeResetPasswordLinkToken(
                $customer,
                $this->random->getUniqueHash()
            );
            $this->emailNotification->newAccount(
                $customer,
                EmailNotificationInterface::NEW_ACCOUNT_EMAIL_REGISTERED_NO_PASSWORD
            );
        } catch (\Exception $exception) {
            $this->logger->error(
                'Unable to send the social login welcome email.',
                ['customer_id' => $customer->getId(), 'exception' => $exception]
            );
        }
    }

    /**
     * Delete a customer that could not be linked to the provider.
     *
     * @param CustomerInterface $customer
     * @return void
     */
    private function deleteIncompleteCustomer(CustomerInterface $customer): void
    {
        $customerId = $customer->getId();
        if (!$customerId) {
            return;
        }

        try {
            $this->customerRepository->deleteById((int)$customerId);
        } catch (\Exception $exception) {
            $this->logger->error(
                'Unable to delete a partially created social customer.',
                ['customer_id' => $customerId, 'exception' => $exception]
            );
        }
    }

    /**
     * Ensure the provider supplied a verified email address before an existing
     * account is linked automatically.
     *
     * @param Profile $profile
     * @param array<string, mixed> $provider
     * @return void
     * @throws LocalizedException
     */
    private function assertEmailVerified(Profile $profile, array $provider): void
    {
        if ($this->isEmailVerified($profile, $provider)) {
            return;
        }

        throw new LocalizedException(
            __(
                'An account with this email address already exists. Sign in with your password before connecting %1.',
                $provider['label']
            )
        );
    }

    /**
     * Check whether the provider returned a verified email address.
     *
     * @param Profile $profile
     * @param array<string, mixed> $provider
     * @return bool
     */
    private function isEmailVerified(Profile $profile, array $provider): bool
    {
        $email = trim((string)$profile->email);
        if ($email === '') {
            return false;
        }

        $verified = $profile->emailVerified;
        if (is_bool($verified)) {
            return $verified;
        }

        if (is_int($verified) || is_string($verified)) {
            $normalized = strtolower(trim((string)$verified));

            if ($normalized === '1' || $normalized === 'true') {
                return true;
            }

            if ($normalized !== '' && strcasecmp($normalized, $email) === 0) {
                return true;
            }
        }

        return $provider['trust_email'];
    }

    /**
     * Resolve the email address stored for the new customer.
     *
     * @param Profile $profile
     * @param string $identifier
     * @param string $code
     * @return string
     */
    private function resolveEmail(Profile $profile, string $identifier, string $code): string
    {
        $email = trim((string)$profile->email);
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            return $email;
        }

        if (!$this->config->isSyntheticEmailEnabled()) {
            return '';
        }

        return $this->buildSyntheticEmail($identifier, $code);
    }

    /**
     * Build a non routable placeholder email for providers without email.
     *
     * @param string $identifier
     * @param string $code
     * @return string
     */
    private function buildSyntheticEmail(string $identifier, string $code): string
    {
        $localPart = preg_replace('/[^a-z0-9]/', '', strtolower($identifier)) ?: 'customer';
        $localPart = substr($localPart, 0, 40);

        return sprintf('%s.%s@%s', $localPart, $code, self::SYNTHETIC_EMAIL_DOMAIN);
    }

    /**
     * Resolve the first and last name from a provider profile.
     *
     * @param Profile $profile
     * @param string $fallback
     * @return string[]
     */
    private function resolveName(Profile $profile, string $fallback): array
    {
        $firstName = trim((string)$profile->firstName);
        $lastName = trim((string)$profile->lastName);

        if ($firstName === '' || $lastName === '') {
            $displayName = trim((string)$profile->displayName);
            $parts = [];
            if ($displayName !== '') {
                $parts = preg_split('/\s+/', $displayName) ?: [];
            }

            if ($firstName === '') {
                $firstName = $parts[0] ?? $fallback;
            }

            if ($lastName === '') {
                $lastName = count($parts) > 1
                    ? implode(' ', array_slice($parts, 1))
                    : $firstName;
            }
        }

        return [mb_substr($firstName, 0, 255), mb_substr($lastName, 0, 255)];
    }
}
