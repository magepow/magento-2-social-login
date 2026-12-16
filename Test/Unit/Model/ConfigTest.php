<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magepow\SocialLogin\Model\Config;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the typed configuration reader.
 */
class ConfigTest extends TestCase
{
    /**
     * @var ScopeConfigInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $scopeConfig;

    /**
     * @var StoreManagerInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $storeManager;

    /**
     * @var Store|\PHPUnit\Framework\MockObject\MockObject
     */
    private $store;

    /**
     * @var Config
     */
    private $config;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $this->storeManager = $this->createMock(StoreManagerInterface::class);
        $this->store = $this->createMock(Store::class);

        $this->store->method('getId')->willReturn(1);
        $this->store->method('getBaseUrl')->willReturn('https://shop.test/');

        $this->storeManager->method('getStore')->willReturn($this->store);

        $this->config = new Config($this->scopeConfig, $this->storeManager);
    }

    /**
     * Verify that the module switch reads the expected path.
     *
     * @return void
     */
    public function testIsEnabledReadsGeneralFlag(): void
    {
        $this->scopeConfig->expects($this->once())
            ->method('isSetFlag')
            ->with('magepow_sociallogin/general/enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->isEnabled());
    }

    /**
     * Verify that provider credentials are trimmed.
     *
     * @return void
     */
    public function testProviderCredentialsAreTrimmed(): void
    {
        $this->scopeConfig->method('getValue')
            ->willReturnCallback(
                static function (string $path) {
                    return $path === 'magepow_sociallogin/google/app_id' ? ' client-id ' : ' secret ';
                }
            );

        $this->assertSame('client-id', $this->config->getAppId('google'));
        $this->assertSame('secret', $this->config->getAppSecret('google'));
        $this->assertTrue($this->config->isProviderConfigured('google'));
    }

    /**
     * Verify that invalid provider codes never reach the configuration layer.
     *
     * @return void
     */
    public function testInvalidProviderCodeIsRejected(): void
    {
        $this->scopeConfig->expects($this->never())->method('isSetFlag');

        $this->assertFalse($this->config->isProviderEnabled('../general'));
        $this->assertFalse($this->config->isValidProviderCode('Google Login'));
    }

    /**
     * Verify that the Facebook API version falls back to the default value.
     *
     * @return void
     */
    public function testFacebookApiVersionFallsBackToDefault(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('latest');

        $this->assertSame(
            Config::DEFAULT_FACEBOOK_API_VERSION,
            $this->config->getFacebookApiVersion()
        );
    }

    /**
     * Verify that a valid Facebook API version is used.
     *
     * @return void
     */
    public function testFacebookApiVersionAcceptsValidVersion(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('v23.0');

        $this->assertSame('v23.0', $this->config->getFacebookApiVersion());
    }

    /**
     * Verify that the Microsoft tenant falls back to the default value.
     *
     * @return void
     */
    public function testMicrosoftTenantFallsBackToDefault(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('tenant/../escape');

        $this->assertSame(Config::DEFAULT_MICROSOFT_TENANT, $this->config->getMicrosoftTenant());
    }

    /**
     * Verify that the display positions are parsed.
     *
     * @return void
     */
    public function testDisplayPositionsAreParsed(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('1,2');

        $this->assertSame([1, 2], $this->config->getDisplayPositions());
    }

    /**
     * Verify that an empty display position list is returned as an empty array.
     *
     * @return void
     */
    public function testEmptyDisplayPositionsReturnEmptyArray(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('');

        $this->assertSame([], $this->config->getDisplayPositions());
    }

    /**
     * Verify that the callback URL is built from the store base URL.
     *
     * @return void
     */
    public function testCallbackUrlIsBuiltFromStoreBaseUrl(): void
    {
        $this->assertSame(
            'https://shop.test/sociallogin/social/login?type=google',
            $this->config->getCallbackUrl('google')
        );
    }

    /**
     * Verify that an invalid provider code produces no callback URL.
     *
     * @return void
     */
    public function testCallbackUrlIsEmptyForInvalidProvider(): void
    {
        $this->assertSame('', $this->config->getCallbackUrl('Google Login'));
    }

    /**
     * Verify that an HTTPS link base URL is reported as secure.
     *
     * @return void
     */
    public function testIsSecureIsTrueForHttpsLinkBaseUrl(): void
    {
        $this->assertTrue($this->config->isSecure());
    }

    /**
     * Verify that an HTTP link base URL is reported as not secure.
     *
     * @return void
     */
    public function testIsSecureIsFalseForHttpLinkBaseUrl(): void
    {
        $store = $this->createMock(Store::class);
        $store->method('getId')->willReturn(1);
        $store->method('getBaseUrl')->willReturn('http://shop.test/');

        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $config = new Config($this->scopeConfig, $storeManager);

        $this->assertFalse($config->isSecure());
    }
}
