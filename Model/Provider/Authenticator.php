<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\Provider;

use Hybridauth\Exception\AuthorizationDeniedException;
use Hybridauth\Exception\Exception as HybridauthException;
use Hybridauth\Logger\Logger;
use Hybridauth\User\Profile;
use Magento\Framework\Exception\LocalizedException;
use Magepow\SocialLogin\Model\Config;
use Magepow\SocialLogin\Model\Hybridauth\Factory;
use Magepow\SocialLogin\Model\Hybridauth\RedirectException;
use Magepow\SocialLogin\Model\Hybridauth\SessionStorage;
use Psr\Log\LoggerInterface;

/**
 * Authenticates a customer against a Hybridauth provider.
 */
class Authenticator
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var Registry
     */
    private $registry;

    /**
     * @var Factory
     */
    private $factory;

    /**
     * @var SessionStorage
     */
    private $storage;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param Config $config
     * @param Registry $registry
     * @param Factory $factory
     * @param SessionStorage $storage
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        Registry $registry,
        Factory $factory,
        SessionStorage $storage,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->registry = $registry;
        $this->factory = $factory;
        $this->storage = $storage;
        $this->logger = $logger;
    }

    /**
     * Start or finish the provider authorization flow.
     *
     * @param string $code
     * @return Profile
     * @throws RedirectException When the customer must visit the provider.
     * @throws LocalizedException
     */
    public function authenticate(string $code): Profile
    {
        $provider = $this->registry->get($code);

        if (!$this->config->isEnabled() || !$this->config->isProviderEnabled($code)) {
            throw new LocalizedException(__('This sign-in method is not available.'));
        }

        if (!$this->config->isProviderConfigured($code)) {
            throw new LocalizedException(__('This sign-in method is not configured.'));
        }

        $redirecting = false;

        try {
            $adapter = $this->factory
                ->create($this->buildConfig($provider), $this->storage)
                ->authenticate($code);

            return $adapter->getUserProfile();
        } catch (RedirectException $exception) {
            $redirecting = true;

            throw $exception;
        } catch (AuthorizationDeniedException $exception) {
            $this->logger->notice(
                'The customer cancelled the social login authorization.',
                ['provider' => $code]
            );

            throw new LocalizedException(__('The sign-in request was cancelled.'), $exception);
        } catch (HybridauthException $exception) {
            $this->logger->error(
                'The social login provider returned an error.',
                ['provider' => $code, 'exception' => $exception]
            );

            throw new LocalizedException(
                __('Unable to sign in with %1. Please try again.', $provider['label']),
                $exception
            );
        } finally {
            if (!$redirecting) {
                $this->storage->clear();
            }
        }
    }

    /**
     * Build the Hybridauth configuration for a provider.
     *
     * @param array<string, mixed> $provider
     * @return array<string, mixed>
     */
    private function buildConfig(array $provider): array
    {
        $code = $provider['code'];

        $providerConfig = [
            'enabled' => true,
            'adapter' => $provider['adapter'],
            'keys' => [
                'id' => $this->config->getAppId($code),
                'secret' => $this->config->getAppSecret($code),
            ],
            'scope' => $provider['scope'],
        ];

        if ($code === Registry::CODE_FACEBOOK) {
            $providerConfig['endpoints'] = [
                'api_base_url' => 'https://graph.facebook.com/'
                    . $this->config->getFacebookApiVersion() . '/',
            ];
        }

        if ($code === Registry::CODE_MICROSOFT) {
            $providerConfig['tenant'] = $this->config->getMicrosoftTenant();
        }

        return [
            'callback' => $this->config->getCallbackUrl($code),
            'providers' => [
                $code => $providerConfig,
            ],
            'debug_mode' => Logger::NONE,
        ];
    }
}
