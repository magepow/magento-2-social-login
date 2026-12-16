<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magepow\SocialLogin\Api\ConfigurationInterface;

/**
 * Typed accessors for the Social Login system configuration.
 */
class Config implements ConfigurationInterface
{
    /**
     * Root configuration path of the module.
     */
    public const XML_PATH_MODULE = 'magepow_sociallogin';

    /**
     * General configuration group.
     */
    public const XML_PATH_GENERAL = 'magepow_sociallogin/general';

    /**
     * Provider configuration group pattern.
     */
    public const XML_PATH_PROVIDER = 'magepow_sociallogin/%s';

    /**
     * Default Facebook Graph API version used by the Hybridauth adapter.
     */
    public const DEFAULT_FACEBOOK_API_VERSION = 'v27.0';

    /**
     * Default Microsoft identity platform authority.
     */
    public const DEFAULT_MICROSOFT_TENANT = 'common';

    /**
     * Regular expression accepted for a provider code.
     */
    private const PROVIDER_CODE_PATTERN = '/^[a-z0-9_]+$/';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Check whether the module is enabled.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_GENERAL . '/enabled', $storeId);
    }

    /**
     * Read a value from the general configuration group.
     *
     * @param string $code
     * @param int|null $storeId
     * @return mixed
     */
    public function getConfigGeneral(string $code = '', ?int $storeId = null): mixed
    {
        $path = self::XML_PATH_GENERAL . ($code !== '' ? '/' . $code : '');

        return $this->getConfigValue($path, $storeId);
    }

    /**
     * Read an arbitrary store scoped configuration value.
     *
     * @param string $path
     * @param int|null $storeId
     * @return mixed
     */
    public function getConfigValue(string $path, ?int $storeId = null): mixed
    {
        return $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Check a boolean store scoped configuration flag.
     *
     * @param string $path
     * @param int|null $storeId
     * @return bool
     */
    public function isSetFlag(string $path, ?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Check whether a provider is enabled.
     *
     * @param string $code
     * @param int|null $storeId
     * @return bool
     */
    public function isProviderEnabled(string $code, ?int $storeId = null): bool
    {
        if (!$this->isValidProviderCode($code)) {
            return false;
        }

        return $this->isSetFlag($this->getProviderPath($code, 'is_enabled'), $storeId);
    }

    /**
     * Check whether a provider has credentials configured.
     *
     * @param string $code
     * @param int|null $storeId
     * @return bool
     */
    public function isProviderConfigured(string $code, ?int $storeId = null): bool
    {
        return $this->getAppId($code, $storeId) !== ''
            && $this->getAppSecret($code, $storeId) !== '';
    }

    /**
     * Retrieve the provider application identifier.
     *
     * @param string $code
     * @param int|null $storeId
     * @return string
     */
    public function getAppId(string $code, ?int $storeId = null): string
    {
        return trim((string)$this->getProviderValue($code, 'app_id', $storeId));
    }

    /**
     * Retrieve the provider application secret.
     *
     * @param string $code
     * @param int|null $storeId
     * @return string
     */
    public function getAppSecret(string $code, ?int $storeId = null): string
    {
        return trim((string)$this->getProviderValue($code, 'app_secret', $storeId));
    }

    /**
     * Retrieve the provider sort order.
     *
     * @param string $code
     * @param int|null $storeId
     * @return int
     */
    public function getSortOrder(string $code, ?int $storeId = null): int
    {
        return (int)$this->getProviderValue($code, 'sort_order', $storeId);
    }

    /**
     * Retrieve the Facebook Graph API version.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getFacebookApiVersion(?int $storeId = null): string
    {
        $version = trim((string)$this->getProviderValue('facebook', 'api_version', $storeId));

        return preg_match('/^v\d{1,2}\.\d$/', $version) === 1
            ? $version
            : self::DEFAULT_FACEBOOK_API_VERSION;
    }

    /**
     * Retrieve the Microsoft identity platform authority.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getMicrosoftTenant(?int $storeId = null): string
    {
        $tenant = trim((string)$this->getProviderValue('microsoft', 'tenant', $storeId));

        return preg_match('/^[A-Za-z0-9.-]+$/', $tenant) === 1
            ? $tenant
            : self::DEFAULT_MICROSOFT_TENANT;
    }

    /**
     * Retrieve the configured button positions as integers.
     *
     * @param int|null $storeId
     * @return int[]
     */
    public function getDisplayPositions(?int $storeId = null): array
    {
        $value = (string)$this->getConfigGeneral('social_display', $storeId);

        if ($value === '') {
            return [];
        }

        $positions = array_map('intval', explode(',', $value));

        return array_values(array_filter($positions));
    }

    /**
     * Check whether a customer account may be created automatically.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isAutoCreateCustomerEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_GENERAL . '/auto_create_customer', $storeId);
    }

    /**
     * Check whether a welcome email with a password setup link is sent.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isWelcomeEmailEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_GENERAL . '/send_welcome_email', $storeId);
    }

    /**
     * Check whether accounts may be created with a generated placeholder email.
     *
     * This is only required for providers that never expose an email address.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isSyntheticEmailEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::XML_PATH_GENERAL . '/allow_synthetic_email', $storeId);
    }

    /**
     * Retrieve the provider callback URL that must be registered at the provider.
     *
     * @param string $code
     * @param int|null $storeId
     * @return string
     */
    public function getCallbackUrl(string $code, ?int $storeId = null): string
    {
        if (!$this->isValidProviderCode($code)) {
            return '';
        }

        $storeId = $storeId ?? $this->getCurrentStoreId();

        return $this->getStoreUrl($storeId, 'sociallogin/social/login', ['type' => $code]);
    }

    /**
     * Check whether the storefront link URL uses HTTPS.
     *
     * The deprecated "web/secure/use_in_frontend" flag is not reliable because
     * Magento can serve a store over HTTPS while the flag keeps its default
     * value. The configured link base URL describes the real scheme.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isSecure(?int $storeId = null): bool
    {
        $store = $this->storeManager->getStore($storeId);
        if (!$store instanceof Store) {
            return false;
        }

        $baseUrl = (string)$store->getBaseUrl(UrlInterface::URL_TYPE_LINK);

        return str_starts_with($baseUrl, 'https://');
    }

    /**
     * Validate a provider code before it is used in a configuration path.
     *
     * @param string $code
     * @return bool
     */
    public function isValidProviderCode(string $code): bool
    {
        return preg_match(self::PROVIDER_CODE_PATTERN, $code) === 1;
    }

    /**
     * Build a storefront URL for the given store view.
     *
     * The raw base URL is used instead of the area specific URL builder so
     * that the callback URL is correct in both the storefront and the admin.
     *
     * @param int $storeId
     * @param string $route
     * @param array<string,string|int> $params
     * @return string
     */
    private function getStoreUrl(int $storeId, string $route, array $params = []): string
    {
        $store = $this->storeManager->getStore($storeId);
        if (!$store instanceof Store) {
            return '';
        }

        $baseUrl = $store->getBaseUrl(UrlInterface::URL_TYPE_LINK, $this->isSecure($storeId));
        $url = rtrim($baseUrl, '/') . '/' . ltrim($route, '/');

        if (!$params) {
            return $url;
        }

        return $url . '?' . http_build_query($params);
    }

    /**
     * Retrieve a provider configuration value.
     *
     * @param string $code
     * @param string $field
     * @param int|null $storeId
     * @return mixed
     */
    private function getProviderValue(string $code, string $field, ?int $storeId = null): mixed
    {
        if (!$this->isValidProviderCode($code)) {
            return null;
        }

        return $this->getConfigValue($this->getProviderPath($code, $field), $storeId);
    }

    /**
     * Build a provider configuration path.
     *
     * @param string $code
     * @param string $field
     * @return string
     */
    private function getProviderPath(string $code, string $field): string
    {
        return sprintf(self::XML_PATH_PROVIDER, $code) . '/' . $field;
    }

    /**
     * Resolve the current store view identifier.
     *
     * @return int
     */
    private function getCurrentStoreId(): int
    {
        $store = $this->storeManager->getStore();
        if ((int)$store->getId() > 0) {
            return (int)$store->getId();
        }

        return (int)$this->storeManager->getDefaultStoreView()->getId();
    }
}
