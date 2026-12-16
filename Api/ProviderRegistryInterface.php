<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Api;

/**
 * Exposes the supported social login providers.
 *
 * @api
 */
interface ProviderRegistryInterface
{
    /**
     * Retrieve all provider definitions, including their code.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array;

    /**
     * Retrieve a single provider definition.
     *
     * @param string $code
     * @return array<string, mixed>
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function get(string $code): array;

    /**
     * Check whether a provider code is supported.
     *
     * @param string $code
     * @return bool
     */
    public function has(string $code): bool;

    /**
     * Retrieve all supported provider codes.
     *
     * @return string[]
     */
    public function getCodes(): array;

    /**
     * Retrieve the display label of a provider.
     *
     * @param string $code
     * @return string
     */
    public function getLabel(string $code): string;
}
