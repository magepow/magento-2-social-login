<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Controller\Social;

use Magento\Customer\Model\Account\Redirect as AccountRedirect;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\Escaper;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magepow\SocialLogin\Controller\Social\Login;
use Magepow\SocialLogin\Model\Config;
use Magepow\SocialLogin\Model\Customer\AccountManager;
use Magepow\SocialLogin\Model\Provider\Authenticator;
use Magepow\SocialLogin\Model\Provider\Registry;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests for the social login controller.
 */
class LoginTest extends TestCase
{
    /**
     * @var Session|\PHPUnit\Framework\MockObject\MockObject
     */
    private $customerSession;

    /**
     * @var Registry|\PHPUnit\Framework\MockObject\MockObject
     */
    private $registry;

    /**
     * @var Authenticator|\PHPUnit\Framework\MockObject\MockObject
     */
    private $authenticator;

    /**
     * @var RequestInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $request;

    /**
     * @var RedirectFactory|\PHPUnit\Framework\MockObject\MockObject
     */
    private $redirectFactory;

    /**
     * @var RawFactory|\PHPUnit\Framework\MockObject\MockObject
     */
    private $rawFactory;

    /**
     * @var Escaper|\PHPUnit\Framework\MockObject\MockObject
     */
    private $escaper;

    /**
     * @var UrlInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $urlBuilder;

    /**
     * @var LoggerInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $logger;

    /**
     * @var Login
     */
    private $controller;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->customerSession = $this->createMock(Session::class);
        $this->registry = $this->createMock(Registry::class);
        $this->authenticator = $this->createMock(Authenticator::class);
        $this->request = $this->createMock(RequestInterface::class);
        $this->redirectFactory = $this->createMock(RedirectFactory::class);
        $this->rawFactory = $this->createMock(RawFactory::class);
        $this->escaper = $this->createMock(Escaper::class);
        $this->urlBuilder = $this->createMock(UrlInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->escaper->method('escapeHtml')->willReturnArgument(0);
        $this->escaper->method('escapeUrl')->willReturnArgument(0);
        $this->escaper->method('escapeJs')->willReturnArgument(0);
        $this->urlBuilder->method('getUrl')->willReturn('/customer/account');

        $this->controller = new Login(
            $this->createMock(Config::class),
            $this->registry,
            $this->authenticator,
            $this->createMock(AccountManager::class),
            $this->customerSession,
            $this->createMock(AccountRedirect::class),
            $this->redirectFactory,
            $this->rawFactory,
            $this->createMock(SecureHtmlRenderer::class),
            $this->escaper,
            $this->urlBuilder,
            $this->request,
            $this->createMock(EventManagerInterface::class),
            $this->createMock(DataObjectFactory::class),
            $this->createMock(CookieManagerInterface::class),
            $this->createMock(CookieMetadataFactory::class),
            $this->logger
        );
    }

    /**
     * Verify that an unknown provider code is treated as a missing page.
     *
     * @return void
     */
    public function testExecuteThrowsNotFoundForUnknownProvider(): void
    {
        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->request->method('getParam')->with('type')->willReturn('unknown');
        $this->registry->method('has')->with('unknown')->willReturn(false);

        $this->expectException(NotFoundException::class);

        $this->controller->execute();
    }

    /**
     * Verify that a signed in customer is redirected to the dashboard.
     *
     * @return void
     */
    public function testExecuteRedirectsSignedInCustomer(): void
    {
        $redirect = $this->createMock(Redirect::class);
        $redirect->expects($this->once())->method('setPath')->with('customer/account')->willReturnSelf();

        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->redirectFactory->method('create')->willReturn($redirect);

        $this->assertSame($redirect, $this->controller->execute());
    }

    /**
     * Verify that provider errors are rendered without exposing details.
     *
     * @return void
     */
    public function testExecuteRendersProviderError(): void
    {
        $contents = '';

        $raw = $this->createMock(Raw::class);
        $raw->method('setContents')
            ->willReturnCallback(
                function (string $html) use (&$contents): Raw {
                    $contents = $html;

                    return $this;
                }
            );
        $raw->method('setHeader')->willReturnSelf();
        $raw->expects($this->once())->method('setHttpResponseCode')->with(400)->willReturnSelf();

        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->request->method('getParam')->with('type')->willReturn('google');
        $this->registry->method('has')->with('google')->willReturn(true);
        $this->authenticator->method('authenticate')
            ->willThrowException(new LocalizedException(__('This sign-in method is not available.')));
        $this->rawFactory->method('create')->willReturn($raw);

        $this->assertSame($raw, $this->controller->execute());
        $this->assertStringContainsString('This sign-in method is not available.', $contents);
        $this->assertStringContainsString('Return to sign in', $contents);
    }
}
