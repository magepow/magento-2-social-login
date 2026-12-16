<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Api;

/**
 * Stores and looks up provider identities linked to customer accounts.
 *
 * @api
 */
interface SocialIdentityRepositoryInterface
{
    /**
     * Retrieve the customer identifier linked to a provider identity.
     *
     * @param string $identifier
     * @param string $providerCode
     * @return int|null
     */
    public function getCustomerIdByIdentifier(string $identifier, string $providerCode): ?int;

    /**
     * Link a provider identity to a customer.
     *
     * @param string $identifier
     * @param int $customerId
     * @param string $providerCode
     * @param bool $passwordEmailSent
     * @return void
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function link(
        string $identifier,
        int $customerId,
        string $providerCode,
        bool $passwordEmailSent = false
    ): void;

    /**
     * Delete every provider identity linked to a customer.
     *
     * @param int $customerId
     * @return void
     */
    public function unlinkByCustomerId(int $customerId): void;
}
