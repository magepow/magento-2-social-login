<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Api;

/**
 * Provides typed access to the Social Login configuration.
 *
 * @api
 */
interface ConfigurationInterface
{
    /**
     * Check whether the module is enabled.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool;

    /**
     * Read a value from the general configuration group.
     *
     * @param string $code
     * @param int|null $storeId
     * @return mixed
     */
    public function getConfigGeneral(string $code = '', ?int $storeId = null): mixed;

    /**
     * Read an arbitrary store scoped configuration value.
     *
     * @param string $path
     * @param int|null $storeId
     * @return mixed
     */
    public function getConfigValue(string $path, ?int $storeId = null): mixed;

    /**
     * Check a boolean store scoped configuration flag.
     *
     * @param string $path
     * @param int|null $storeId
     * @return bool
     */
    public function isSetFlag(string $path, ?int $storeId = null): bool;

    /**
     * Check whether a provider is enabled.
     *
     * @param string $code
     * @param int|null $storeId
     * @return bool
     */
    public function isProviderEnabled(string $code, ?int $storeId = null): bool;

    /**
     * Check whether a provider has credentials configured.
     *
     * @param string $code
     * @param int|null $storeId
     * @return bool
     */
    public function isProviderConfigured(string $code, ?int $storeId = null): bool;

    /**
     * Retrieve the provider application identifier.
     *
     * @param string $code
     * @param int|null $storeId
     * @return string
     */
    public function getAppId(string $code, ?int $storeId = null): string;

    /**
     * Retrieve the provider application secret.
     *
     * @param string $code
     * @param int|null $storeId
     * @return string
     */
    public function getAppSecret(string $code, ?int $storeId = null): string;

    /**
     * Retrieve the provider sort order.
     *
     * @param string $code
     * @param int|null $storeId
     * @return int
     */
    public function getSortOrder(string $code, ?int $storeId = null): int;

    /**
     * Retrieve the Facebook Graph API version.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getFacebookApiVersion(?int $storeId = null): string;

    /**
     * Retrieve the Microsoft identity platform authority.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getMicrosoftTenant(?int $storeId = null): string;

    /**
     * Retrieve the configured button positions as integers.
     *
     * @param int|null $storeId
     * @return int[]
     */
    public function getDisplayPositions(?int $storeId = null): array;

    /**
     * Check whether a customer account may be created automatically.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isAutoCreateCustomerEnabled(?int $storeId = null): bool;

    /**
     * Check whether a welcome email with a password setup link is sent.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isWelcomeEmailEnabled(?int $storeId = null): bool;

    /**
     * Check whether accounts may be created with a generated placeholder email.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isSyntheticEmailEnabled(?int $storeId = null): bool;

    /**
     * Retrieve the provider callback URL that must be registered at the provider.
     *
     * @param string $code
     * @param int|null $storeId
     * @return string
     */
    public function getCallbackUrl(string $code, ?int $storeId = null): string;

    /**
     * Check whether the storefront link URL uses HTTPS.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isSecure(?int $storeId = null): bool;

    /**
     * Validate a provider code before it is used in a configuration path.
     *
     * @param string $code
     * @return bool
     */
    public function isValidProviderCode(string $code): bool;
}
