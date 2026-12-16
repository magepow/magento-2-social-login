<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Model\Social;

use Magento\Customer\Model\Account\Redirect as AccountRedirect;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\DataObject;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Url\HostChecker;
use Magento\Framework\UrlInterface;
use Magepow\SocialLogin\Model\Social\LoginRedirectResolver;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests for the post login redirect resolver.
 *
 * @SuppressWarnings("PHPMD.UnusedFormalParameter")
 */
class LoginRedirectResolverTest extends TestCase
{
    /**
     * @var UrlInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $urlBuilder;

    /**
     * @var AccountRedirect|\PHPUnit\Framework\MockObject\MockObject
     */
    private $accountRedirect;

    /**
     * @var Session|\PHPUnit\Framework\MockObject\MockObject
     */
    private $customerSession;

    /**
     * @var HostChecker|\PHPUnit\Framework\MockObject\MockObject
     */
    private $hostChecker;

    /**
     * @var EventManagerInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $eventManager;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->urlBuilder = $this->createMock(UrlInterface::class);
        $this->accountRedirect = $this->createMock(AccountRedirect::class);
        $this->customerSession = $this->createMock(Session::class);
        $this->hostChecker = $this->createMock(HostChecker::class);
        $this->eventManager = $this->createMock(EventManagerInterface::class);

        $this->urlBuilder->method('getUrl')->with('customer/account')->willReturn('https://shop.test/customer/account');
        $this->hostChecker->method('isOwnOrigin')
            ->willReturnCallback(
                static function (string $url): bool {
                    return str_starts_with($url, 'https://shop.test/');
                }
            );
    }

    /**
     * Verify that the account redirect is used when it is safe.
     *
     * @return void
     */
    public function testResolveUsesSafeAccountRedirect(): void
    {
        $result = $this->createMock(Redirect::class);
        $this->accountRedirect->method('getRedirect')->willReturn($result);
        $this->customerSession->method('getData')
            ->with('before_auth_url', true)
            ->willReturn('https://shop.test/checkout/cart');
        $this->eventManager->expects($this->once())
            ->method('dispatch')
            ->with(
                LoginRedirectResolver::EVENT_GET_LOGIN_REDIRECT,
                $this->callback(
                    static function (array $data): bool {
                        return isset($data['object'])
                            && $data['object'] instanceof DataObject
                            && $data['object']->getData('url') === 'https://shop.test/checkout/cart';
                    }
                )
            );

        $resolver = $this->createResolver();

        // The event does not change the URL, so the safe account redirect wins.
        $this->assertSame('https://shop.test/checkout/cart', $resolver->resolve());
    }

    /**
     * Verify that an external redirect from the event is rejected.
     *
     * @return void
     */
    public function testResolveRejectsUnsafeEventRedirect(): void
    {
        $this->accountRedirect->method('getRedirect')->willReturn(null);
        $this->eventManager->method('dispatch')
            ->willReturnCallback(
                function (string $eventName, array $data): void {
                    $data['object']->setData('url', 'https://evil.example/phishing');
                }
            );

        $resolver = $this->createResolver();

        $this->assertSame('https://shop.test/customer/account', $resolver->resolve());
    }

    /**
     * Verify that a relative redirect from the event is accepted.
     *
     * @return void
     */
    public function testResolveAcceptsRelativeEventRedirect(): void
    {
        $this->accountRedirect->method('getRedirect')->willReturn(null);
        $this->eventManager->method('dispatch')
            ->willReturnCallback(
                function (string $eventName, array $data): void {
                    $data['object']->setData('url', '/sales/order/history');
                }
            );

        $resolver = $this->createResolver();

        $this->assertSame('/sales/order/history', $resolver->resolve());
    }

    /**
     * Build the resolver with mocked dependencies.
     *
     * @return LoginRedirectResolver
     */
    private function createResolver(): LoginRedirectResolver
    {
        $dataObjectFactory = $this->createMock(DataObjectFactory::class);
        $dataObjectFactory->method('create')
            ->willReturnCallback(
                static function (array $arguments = []): DataObject {
                    return new DataObject($arguments['data'] ?? []);
                }
            );

        return new LoginRedirectResolver(
            $this->urlBuilder,
            $this->accountRedirect,
            $this->customerSession,
            $this->hostChecker,
            $dataObjectFactory,
            $this->eventManager,
            $this->createMock(LoggerInterface::class)
        );
    }
}
