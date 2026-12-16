<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use Magepow\SocialLogin\Api\ConfigurationInterface;
use Magepow\SocialLogin\Api\ProviderRegistryInterface;
use Magepow\SocialLogin\Model\System\Config\Source\Position;
use Magepow\SocialLogin\ViewModel\SocialButtons;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the social login button view model.
 */
class SocialButtonsTest extends TestCase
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
     * @var UrlInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $urlBuilder;

    /**
     * @var RequestInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $request;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->config = $this->createMock(ConfigurationInterface::class);
        $this->registry = $this->createMock(ProviderRegistryInterface::class);
        $this->urlBuilder = $this->createMock(UrlInterface::class);
        $this->request = $this->createMock(RequestInterface::class);

        $this->registry->method('all')->willReturn(
            [
                'google' => [
                    'code' => 'google',
                    'label' => 'Google',
                    'adapter' => \Hybridauth\Provider\Google::class,
                    'scope' => 'openid email profile',
                    'sort_order' => 20,
                    'trust_email' => false,
                ],
                'github' => [
                    'code' => 'github',
                    'label' => 'GitHub',
                    'adapter' => \Hybridauth\Provider\GitHub::class,
                    'scope' => 'user:email',
                    'sort_order' => 10,
                    'trust_email' => false,
                ],
            ]
        );
    }

    /**
     * Verify that the buttons are hidden when the module is disabled.
     *
     * @return void
     */
    public function testCanShowReturnsFalseWhenModuleIsDisabled(): void
    {
        $this->config->method('isEnabled')->willReturn(false);

        $this->assertFalse($this->createViewModel()->canShow());
    }

    /**
     * Verify that the login page position controls the visibility.
     *
     * @return void
     */
    public function testCanShowChecksTheCurrentPosition(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('getDisplayPositions')->willReturn([Position::PAGE_CREATE]);
        $this->request->method('getModuleName')->willReturn('customer');
        $this->request->method('getActionName')->willReturn('login');

        $this->assertFalse($this->createViewModel()->canShow());
    }

    /**
     * Verify that only enabled and configured providers are listed.
     *
     * @return void
     */
    public function testGetButtonsFiltersUnavailableProviders(): void
    {
        $this->config->method('isProviderEnabled')->willReturnCallback(
            static function (string $code): bool {
                return $code === 'google';
            }
        );
        $this->config->method('isProviderConfigured')->willReturn(true);
        $this->config->method('getSortOrder')->willReturn(0);
        $this->config->method('isSecure')->willReturn(true);
        $this->urlBuilder->method('getUrl')->willReturn('https://shop.test/sociallogin/social/login?type=google');

        $buttons = $this->createViewModel()->getButtons();

        $this->assertSame(['google'], array_keys($buttons));
        $this->assertSame('https://shop.test/sociallogin/social/login?type=google', $buttons['google']['url']);
    }

    /**
     * Verify that the button data-mage-init configuration is valid JSON.
     *
     * @return void
     */
    public function testGetButtonMageInitSerializesConfiguration(): void
    {
        $config = json_decode(
            $this->createViewModel()->getButtonMageInit('google', 'https://shop.test/login?type=google'),
            true
        );

        $this->assertSame(
            [
                'magepowSocialProvider' => [
                    'url' => 'https://shop.test/login?type=google',
                    'label' => 'google',
                ],
            ],
            $config
        );
    }

    /**
     * Build the view model with the shared mocks.
     *
     * @return SocialButtons
     */
    private function createViewModel(): SocialButtons
    {
        return new SocialButtons(
            $this->config,
            $this->registry,
            $this->urlBuilder,
            $this->request,
            new Json()
        );
    }
}
