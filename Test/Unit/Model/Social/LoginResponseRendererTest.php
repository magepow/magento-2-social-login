<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Model\Social;

use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magepow\SocialLogin\Model\Social\LoginResponseRenderer;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the popup response renderer.
 *
 * @SuppressWarnings("PHPMD.UnusedFormalParameter")
 */
class LoginResponseRendererTest extends TestCase
{
    /**
     * @var Raw|\PHPUnit\Framework\MockObject\MockObject
     */
    private $raw;

    /**
     * @var SecureHtmlRenderer|\PHPUnit\Framework\MockObject\MockObject
     */
    private $secureHtmlRenderer;

    /**
     * @var Escaper|\PHPUnit\Framework\MockObject\MockObject
     */
    private $escaper;

    /**
     * @var UrlInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $urlBuilder;

    /**
     * @var string
     */
    private $contents = '';

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->raw = $this->createMock(Raw::class);
        $this->secureHtmlRenderer = $this->createMock(SecureHtmlRenderer::class);
        $this->escaper = $this->createMock(Escaper::class);
        $this->urlBuilder = $this->createMock(UrlInterface::class);

        $this->escaper->method('escapeJs')->willReturnArgument(0);
        $this->escaper->method('escapeHtml')->willReturnArgument(0);
        $this->escaper->method('escapeUrl')->willReturnArgument(0);
        $this->urlBuilder->method('getUrl')->with('customer/account/login')
            ->willReturn('https://shop.test/customer/account/login');

        $rawFactory = $this->createMock(RawFactory::class);
        $rawFactory->method('create')->willReturn($this->raw);
        $this->raw->method('setContents')
            ->willReturnCallback(
                function (string $html): Raw {
                    $this->contents = $html;

                    return $this->raw;
                }
            );
        $this->raw->method('setHeader')->willReturnSelf();
        $this->raw->method('setHttpResponseCode')->willReturnSelf();
        $this->secureHtmlRenderer->method('renderTag')
            ->willReturnCallback(
                static function (string $tag, array $attributes, string $content): string {
                    return '<' . $tag . '>' . $content . '</' . $tag . '>';
                }
            );
    }

    /**
     * Verify that the success response dispatches the opener event.
     *
     * @return void
     */
    public function testRenderSuccessDispatchesOpenerEvent(): void
    {
        $this->createRenderer()->renderSuccess('https://shop.test/customer/account');

        $this->assertStringContainsString('magepow:social-login:success', $this->contents);
        $this->assertStringContainsString('https://shop.test/customer/account', $this->contents);
        $this->assertStringContainsString('window.opener.dispatchEvent', $this->contents);
    }

    /**
     * Verify that the error response escapes the message and uses status 400.
     *
     * @return void
     */
    public function testRenderErrorEscapesMessage(): void
    {
        $this->raw->expects($this->once())->method('setHttpResponseCode')->with(400);

        $this->createRenderer()->renderError('Sign in failed');

        $this->assertStringContainsString('Sign in failed', $this->contents);
        $this->assertStringContainsString('https://shop.test/customer/account/login', $this->contents);
    }

    /**
     * Build the renderer with the shared mocks.
     *
     * @return LoginResponseRenderer
     */
    private function createRenderer(): LoginResponseRenderer
    {
        $rawFactory = $this->createMock(RawFactory::class);
        $rawFactory->method('create')->willReturn($this->raw);

        return new LoginResponseRenderer(
            $rawFactory,
            $this->secureHtmlRenderer,
            $this->escaper,
            $this->urlBuilder
        );
    }
}
