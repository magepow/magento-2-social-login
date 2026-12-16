<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\Social;

use Magento\Customer\Model\Account\Redirect as AccountRedirect;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\DataObject;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Url\HostChecker;
use Magento\Framework\UrlInterface;
use Psr\Log\LoggerInterface;

/**
 * Resolves the URL the customer is sent to after a successful social login.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class LoginRedirectResolver
{
    /**
     * Event dispatched so other modules can customize the redirect URL.
     */
    public const EVENT_GET_LOGIN_REDIRECT = 'magepow_sociallogin_get_login_redirect';

    /**
     * @param UrlInterface $urlBuilder
     * @param AccountRedirect $accountRedirect
     * @param Session $customerSession
     * @param HostChecker $hostChecker
     * @param DataObjectFactory $dataObjectFactory
     * @param EventManagerInterface $eventManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly AccountRedirect $accountRedirect,
        private readonly Session $customerSession,
        private readonly HostChecker $hostChecker,
        private readonly DataObjectFactory $dataObjectFactory,
        private readonly EventManagerInterface $eventManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Resolve the URL the customer is sent to after a successful login.
     *
     * @return string
     */
    public function resolve(): string
    {
        $url = $this->urlBuilder->getUrl('customer/account');

        try {
            $accountResult = $this->accountRedirect->getRedirect();
            if ($accountResult instanceof Redirect) {
                $redirectUrl = (string)$this->customerSession->getData('before_auth_url', true);
                if ($redirectUrl !== '' && $this->isSafeRedirectUrl($redirectUrl)) {
                    $url = $redirectUrl;
                }
            }
        } catch (\Exception $exception) {
            $this->logger->warning(
                'Unable to resolve the requested redirect URL after a social login.',
                ['exception' => $exception]
            );
        }

        /** @var DataObject $redirect */
        $redirect = $this->dataObjectFactory->create(['data' => ['url' => $url]]);
        $this->eventManager->dispatch(
            self::EVENT_GET_LOGIN_REDIRECT,
            ['object' => $redirect]
        );

        $redirectUrl = $redirect->getData('url');

        return is_string($redirectUrl) && $redirectUrl !== '' && $this->isSafeRedirectUrl($redirectUrl)
            ? $redirectUrl
            : $url;
    }

    /**
     * Check that a stored redirect URL points to the current store.
     *
     * @param string $url
     * @return bool
     */
    private function isSafeRedirectUrl(string $url): bool
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }

        if (preg_match('#^https?://#i', $url) !== 1) {
            return false;
        }

        return $this->hostChecker->isOwnOrigin($url);
    }
}
