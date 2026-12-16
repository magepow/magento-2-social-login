<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Controller\Social;

use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;
use Magepow\SocialLogin\Api\AccountResolverInterface;
use Magepow\SocialLogin\Api\ProviderRegistryInterface;
use Magepow\SocialLogin\Api\SocialAuthenticatorInterface;
use Magepow\SocialLogin\Controller\Social\Login;
use Magepow\SocialLogin\Model\Customer\LoginService;
use Magepow\SocialLogin\Model\Social\LoginRedirectResolver;
use Magepow\SocialLogin\Model\Social\LoginResponseRenderer;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests for the social login controller.
 *
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 */
class LoginTest extends TestCase
{
    /**
     * @var Session|\PHPUnit\Framework\MockObject\MockObject
     */
    private $customerSession;

    /**
     * @var ProviderRegistryInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $registry;

    /**
     * @var SocialAuthenticatorInterface|\PHPUnit\Framework\MockObject\MockObject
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
     * @var LoginResponseRenderer|\PHPUnit\Framework\MockObject\MockObject
     */
    private $responseRenderer;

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
        $this->registry = $this->createMock(ProviderRegistryInterface::class);
        $this->authenticator = $this->createMock(SocialAuthenticatorInterface::class);
        $this->request = $this->createMock(RequestInterface::class);
        $this->redirectFactory = $this->createMock(RedirectFactory::class);
        $this->responseRenderer = $this->createMock(LoginResponseRenderer::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->controller = new Login(
            $this->registry,
            $this->authenticator,
            $this->createMock(AccountResolverInterface::class),
            $this->customerSession,
            $this->redirectFactory,
            $this->request,
            $this->createMock(LoginService::class),
            $this->createMock(LoginRedirectResolver::class),
            $this->responseRenderer,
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
     * Verify that non string provider parameters are rejected.
     *
     * @return void
     */
    public function testExecuteRejectsNonStringProviderParameter(): void
    {
        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->request->method('getParam')->with('type')->willReturn(['google']);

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
        $raw = $this->createMock(Raw::class);

        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->request->method('getParam')->with('type')->willReturn('google');
        $this->registry->method('has')->with('google')->willReturn(true);
        $this->authenticator->method('authenticate')
            ->willThrowException(new LocalizedException(__('This sign-in method is not available.')));
        $this->responseRenderer->expects($this->once())
            ->method('renderError')
            ->with('This sign-in method is not available.')
            ->willReturn($raw);

        $this->assertSame($raw, $this->controller->execute());
    }
}
