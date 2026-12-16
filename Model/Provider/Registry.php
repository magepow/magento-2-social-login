<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\Provider;

use Hybridauth\Provider\Discord;
use Hybridauth\Provider\Facebook;
use Hybridauth\Provider\GitHub;
use Hybridauth\Provider\Google;
use Hybridauth\Provider\LinkedInOpenID;
use Hybridauth\Provider\MicrosoftGraph;
use Hybridauth\Provider\Reddit;
use Hybridauth\Provider\X;
use Magento\Framework\Exception\LocalizedException;
use Magepow\SocialLogin\Api\ProviderRegistryInterface;

/**
 * Registry of the supported Hybridauth providers.
 */
class Registry implements ProviderRegistryInterface
{
    /**
     * Facebook provider code.
     */
    public const CODE_FACEBOOK = 'facebook';

    /**
     * Google provider code.
     */
    public const CODE_GOOGLE = 'google';

    /**
     * Microsoft provider code.
     */
    public const CODE_MICROSOFT = 'microsoft';

    /**
     * LinkedIn provider code.
     */
    public const CODE_LINKEDIN = 'linkedin';

    /**
     * X provider code.
     *
     * The legacy configuration path "twitter" is kept for backward
     * compatibility with existing installations.
     */
    public const CODE_X = 'twitter';

    /**
     * GitHub provider code.
     */
    public const CODE_GITHUB = 'github';

    /**
     * Discord provider code.
     */
    public const CODE_DISCORD = 'discord';

    /**
     * Reddit provider code.
     */
    public const CODE_REDDIT = 'reddit';

    /**
     * Provider definitions keyed by configuration code.
     *
     * "trust_email" marks providers that guarantee the email address returned
     * in the profile is verified but do not expose an explicit verification
     * flag through Hybridauth.
     *
     * @var array<string, array<string, mixed>>
     */
    private const PROVIDERS = [
        self::CODE_FACEBOOK => [
            'label' => 'Facebook',
            'adapter' => Facebook::class,
            'scope' => 'email,public_profile',
            'sort_order' => 10,
            'trust_email' => true,
        ],
        self::CODE_GOOGLE => [
            'label' => 'Google',
            'adapter' => Google::class,
            'scope' => 'openid email profile',
            'sort_order' => 20,
            'trust_email' => false,
        ],
        self::CODE_MICROSOFT => [
            'label' => 'Microsoft',
            'adapter' => MicrosoftGraph::class,
            'scope' => 'openid profile email User.Read offline_access',
            'sort_order' => 30,
            'trust_email' => true,
        ],
        self::CODE_LINKEDIN => [
            'label' => 'LinkedIn',
            'adapter' => LinkedInOpenID::class,
            'scope' => 'openid profile email',
            'sort_order' => 40,
            'trust_email' => false,
        ],
        self::CODE_X => [
            'label' => 'X',
            'adapter' => X::class,
            'scope' => 'tweet.read users.read users.email offline.access',
            'sort_order' => 50,
            'trust_email' => false,
        ],
        self::CODE_GITHUB => [
            'label' => 'GitHub',
            'adapter' => GitHub::class,
            'scope' => 'user:email',
            'sort_order' => 60,
            'trust_email' => false,
        ],
        self::CODE_DISCORD => [
            'label' => 'Discord',
            'adapter' => Discord::class,
            'scope' => 'identify email',
            'sort_order' => 70,
            'trust_email' => false,
        ],
        self::CODE_REDDIT => [
            'label' => 'Reddit',
            'adapter' => Reddit::class,
            'scope' => 'identity',
            'sort_order' => 80,
            'trust_email' => false,
        ],
    ];

    /**
     * Retrieve all provider definitions, including their code.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        $providers = [];

        foreach (self::PROVIDERS as $code => $provider) {
            $providers[$code] = ['code' => $code] + $provider;
        }

        return $providers;
    }

    /**
     * Retrieve a single provider definition.
     *
     * @param string $code
     * @return array<string, mixed>
     * @throws LocalizedException
     */
    public function get(string $code): array
    {
        $providers = $this->all();

        if (!isset($providers[$code])) {
            throw new LocalizedException(__('The requested social login provider is not supported.'));
        }

        return $providers[$code];
    }

    /**
     * Check whether a provider code is supported.
     *
     * @param string $code
     * @return bool
     */
    public function has(string $code): bool
    {
        return isset(self::PROVIDERS[$code]);
    }

    /**
     * Retrieve all supported provider codes.
     *
     * @return string[]
     */
    public function getCodes(): array
    {
        return array_keys(self::PROVIDERS);
    }

    /**
     * Retrieve the display label of a provider.
     *
     * @param string $code
     * @return string
     */
    public function getLabel(string $code): string
    {
        return self::PROVIDERS[$code]['label'] ?? $code;
    }
}
