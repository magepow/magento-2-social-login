<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Model\Provider;

use Magento\Framework\Exception\LocalizedException;
use Magepow\SocialLogin\Model\Provider\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the provider registry.
 */
class RegistryTest extends TestCase
{
    /**
     * @var Registry
     */
    private $registry;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->registry = new Registry();
    }

    /**
     * Verify that every supported provider is registered with its metadata.
     *
     * @return void
     */
    public function testAllReturnsEverySupportedProvider(): void
    {
        $providers = $this->registry->all();

        $this->assertCount(8, $providers);
        $this->assertSame(
            ['facebook', 'google', 'microsoft', 'linkedin', 'twitter', 'github', 'discord', 'reddit'],
            array_keys($providers)
        );

        foreach ($providers as $code => $provider) {
            $this->assertSame($code, $provider['code']);
            $this->assertNotSame('', $provider['label']);
            $this->assertTrue(class_exists($provider['adapter']) || interface_exists($provider['adapter']));
            $this->assertNotSame('', $provider['scope']);
            $this->assertIsInt($provider['sort_order']);
            $this->assertIsBool($provider['trust_email']);
        }
    }

    /**
     * Verify that provider codes can be checked.
     *
     * @return void
     */
    public function testHasDetectsSupportedAndUnknownProviders(): void
    {
        $this->assertTrue($this->registry->has('google'));
        $this->assertTrue($this->registry->has('twitter'));
        $this->assertFalse($this->registry->has('instagram'));
        $this->assertFalse($this->registry->has(''));
    }

    /**
     * Verify that an unsupported provider raises a localized exception.
     *
     * @return void
     */
    public function testGetThrowsForUnsupportedProvider(): void
    {
        $this->expectException(LocalizedException::class);

        $this->registry->get('instagram');
    }

    /**
     * Verify that the provider label is returned.
     *
     * @return void
     */
    public function testGetLabelReturnsProviderLabel(): void
    {
        $this->assertSame('Microsoft', $this->registry->getLabel('microsoft'));
        $this->assertSame('X', $this->registry->getLabel('twitter'));
    }

    /**
     * Verify that the supported provider codes are returned.
     *
     * @return void
     */
    public function testGetCodesReturnsSupportedCodes(): void
    {
        $this->assertSame(
            ['facebook', 'google', 'microsoft', 'linkedin', 'twitter', 'github', 'discord', 'reddit'],
            $this->registry->getCodes()
        );
    }
}
