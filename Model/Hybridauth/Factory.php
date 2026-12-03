<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\Hybridauth;

use Hybridauth\HttpClient\Util;
use Hybridauth\Hybridauth;
use Hybridauth\Storage\StorageInterface;

/**
 * Builds Hybridauth instances and converts provider redirects into exceptions.
 *
 * Hybridauth normally sends a Location header and calls exit(). Magento must
 * stay in control of the response, so the redirect handler throws a
 * RedirectException that the controller turns into a Magento redirect result.
 */
class Factory
{
    /**
     * Create a Hybridauth facade.
     *
     * The redirect handler is registered on every creation because the
     * Hybridauth redirect handler is a process-wide static callback. Setting
     * it again is idempotent and keeps the factory free of static state.
     *
     * @param array<string, mixed> $config
     * @param StorageInterface $storage
     * @return Hybridauth
     */
    public function create(array $config, StorageInterface $storage): Hybridauth
    {
        Util::setRedirectHandler(
            static function ($url): void {
                throw new RedirectException((string)$url);
            }
        );

        return new Hybridauth($config, null, $storage);
    }
}
