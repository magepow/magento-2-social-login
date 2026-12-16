<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Model\Provider;

use Hybridauth\Adapter\AdapterInterface;
use Hybridauth\Hybridauth;
use Hybridauth\User\Profile;
use Magento\Framework\Exception\LocalizedException;
use Magepow\SocialLogin\Api\ConfigurationInterface;
use Magepow\SocialLogin\Model\Hybridauth\Factory;
use Magepow\SocialLogin\Model\Hybridauth\RedirectException;
use Magepow\SocialLogin\Model\Hybridauth\SessionStorage;
use Magepow\SocialLogin\Model\Provider\Authenticator;
use Magepow\SocialLogin\Api\ProviderRegistryInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests for the provider authenticator.
 */
class AuthenticatorTest extends TestCase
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
     * @var Factory|\PHPUnit\Framework\MockObject\MockObject
     */
    private $factory;

    /**
     * @var SessionStorage|\PHPUnit\Framework\MockObject\MockObject
     */
    private $storage;

    /**
     * @var LoggerInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $logger;

    /**
     * @var Authenticator
     */
    private $authenticator;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->config = $this->createMock(ConfigurationInterface::class);
        $this->registry = $this->createMock(ProviderRegistryInterface::class);
        $this->factory = $this->createMock(Factory::class);
        $this->storage = $this->createMock(SessionStorage::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->authenticator = new Authenticator(
            $this->config,
            $this->registry,
            $this->factory,
            $this->storage,
            $this->logger
        );
    }

    /**
     * Verify that a disabled provider cannot be used.
     *
     * @return void
     */
    public function testAuthenticateRejectsDisabledProvider(): void
    {
        $this->registry->method('get')->willReturn($this->getProvider('google'));
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('isProviderEnabled')->willReturn(false);
        $this->factory->expects($this->never())->method('create');

        $this->expectException(LocalizedException::class);

        $this->authenticator->authenticate('google');
    }

    /**
     * Verify that a provider without credentials cannot be used.
     *
     * @return void
     */
    public function testAuthenticateRejectsUnconfiguredProvider(): void
    {
        $this->registry->method('get')->willReturn($this->getProvider('google'));
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('isProviderEnabled')->willReturn(true);
        $this->config->method('isProviderConfigured')->willReturn(false);
        $this->factory->expects($this->never())->method('create');

        $this->expectException(LocalizedException::class);

        $this->authenticator->authenticate('google');
    }

    /**
     * Verify that a provider redirect is passed to the caller.
     *
     * @return void
     */
    public function testAuthenticatePropagatesRedirect(): void
    {
        $redirect = new RedirectException('https://provider.test/authorize');

        $this->registry->method('get')->willReturn($this->getProvider('google'));
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('isProviderEnabled')->willReturn(true);
        $this->config->method('isProviderConfigured')->willReturn(true);

        $hybridauth = $this->createMock(Hybridauth::class);
        $hybridauth->method('authenticate')->willThrowException($redirect);
        $this->factory->method('create')->willReturn($hybridauth);

        try {
            $this->authenticator->authenticate('google');
            $this->fail('The redirect exception was not propagated.');
        } catch (RedirectException $exception) {
            $this->assertSame($redirect, $exception);
        }
    }

    /**
     * Verify that the provider profile is returned.
     *
     * @return void
     */
    public function testAuthenticateReturnsProviderProfile(): void
    {
        $profile = new Profile();
        /** @phpstan-ignore assign.propertyType */
        $profile->identifier = '12345';

        $adapter = $this->createMock(AdapterInterface::class);
        $adapter->method('getUserProfile')->willReturn($profile);

        $hybridauth = $this->createMock(Hybridauth::class);
        $hybridauth->method('authenticate')->willReturn($adapter);

        $this->registry->method('get')->willReturn($this->getProvider('google'));
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('isProviderEnabled')->willReturn(true);
        $this->config->method('isProviderConfigured')->willReturn(true);
        $this->factory->method('create')->willReturn($hybridauth);

        $this->assertSame($profile, $this->authenticator->authenticate('google'));
    }

    /**
     * Verify that the Facebook adapter receives the configured Graph API version.
     *
     * @return void
     */
    public function testAuthenticateBuildsFacebookConfiguration(): void
    {
        $capturedConfig = [];

        $hybridauth = $this->createMock(Hybridauth::class);
        $hybridauth->method('authenticate')
            ->willThrowException(new RedirectException('https://provider.test/authorize'));

        $this->registry->method('get')->willReturn($this->getProvider('facebook'));
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('isProviderEnabled')->willReturn(true);
        $this->config->method('isProviderConfigured')->willReturn(true);
        $this->config->method('getAppId')->willReturn('app-id');
        $this->config->method('getAppSecret')->willReturn('app-secret');
        $this->config->method('getCallbackUrl')->willReturn('https://shop.test/callback');
        $this->config->method('getFacebookApiVersion')->willReturn('v23.0');

        $this->factory->expects($this->once())
            ->method('create')
            ->with(
                $this->callback(
                    function (array $config) use (&$capturedConfig): bool {
                        $capturedConfig = $config;

                        return true;
                    }
                ),
                $this->storage
            )
            ->willReturn($hybridauth);

        try {
            $this->authenticator->authenticate('facebook');
        } catch (RedirectException $exception) {
            // Expected: the authorization flow continues in the browser.
        }

        $this->assertSame('https://shop.test/callback', $capturedConfig['callback']);
        $this->assertSame(
            'https://graph.facebook.com/v23.0/',
            $capturedConfig['providers']['facebook']['endpoints']['api_base_url']
        );
        $this->assertSame('app-id', $capturedConfig['providers']['facebook']['keys']['id']);
        $this->assertSame('app-secret', $capturedConfig['providers']['facebook']['keys']['secret']);
    }

    /**
     * Build a provider definition for the registry mock.
     *
     * @param string $code
     * @return array<string, mixed>
     */
    private function getProvider(string $code): array
    {
        return [
            'code' => $code,
            'label' => ucfirst($code),
            'adapter' => \Hybridauth\Provider\Google::class,
            'scope' => 'openid email profile',
            'sort_order' => 10,
            'trust_email' => false,
        ];
    }
}
