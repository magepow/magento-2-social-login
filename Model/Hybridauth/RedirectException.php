<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\Hybridauth;

use RuntimeException;

/**
 * Signals that the customer must be redirected to the provider authorization page.
 */
class RedirectException extends RuntimeException
{
    /**
     * @var string
     */
    private $redirectUrl;

    /**
     * @param string $redirectUrl
     */
    public function __construct(string $redirectUrl)
    {
        $this->redirectUrl = $redirectUrl;

        parent::__construct('The customer must be redirected to the provider.');
    }

    /**
     * Retrieve the provider authorization URL.
     *
     * @return string
     */
    public function getRedirectUrl(): string
    {
        return $this->redirectUrl;
    }
}
