<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Controller\Social;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Account\Redirect as AccountRedirect;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\DataObject;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\Escaper;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magepow\SocialLogin\Model\Config;
use Magepow\SocialLogin\Model\Customer\AccountManager;
use Magepow\SocialLogin\Model\Hybridauth\RedirectException;
use Magepow\SocialLogin\Model\Provider\Authenticator;
use Magepow\SocialLogin\Model\Provider\Registry;
use Psr\Log\LoggerInterface;

/**
 * Handles the provider authorization start and callback requests.
 */
class Login implements HttpGetActionInterface
{
    /**
     * Name of the cache session cookie removed after a successful login.
     */
    private const CACHE_SESSION_COOKIE = 'mage-cache-sessid';

    /**
     * @var Config
     */
    private $config;

    /**
     * @var Registry
     */
    private $registry;

    /**
     * @var Authenticator
     */
    private $authenticator;

    /**
     * @var AccountManager
     */
    private $accountManager;

    /**
     * @var Session
     */
    private $customerSession;

    /**
     * @var AccountRedirect
     */
    private $accountRedirect;

    /**
     * @var RedirectFactory
     */
    private $resultRedirectFactory;

    /**
     * @var RawFactory
     */
    private $resultRawFactory;

    /**
     * @var SecureHtmlRenderer
     */
    private $secureHtmlRenderer;

    /**
     * @var Escaper
     */
    private $escaper;

    /**
     * @var UrlInterface
     */
    private $urlBuilder;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var EventManagerInterface
     */
    private $eventManager;

    /**
     * @var DataObjectFactory
     */
    private $dataObjectFactory;

    /**
     * @var CookieManagerInterface
     */
    private $cookieManager;

    /**
     * @var CookieMetadataFactory
     */
    private $cookieMetadataFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param Config $config
     * @param Registry $registry
     * @param Authenticator $authenticator
     * @param AccountManager $accountManager
     * @param Session $customerSession
     * @param AccountRedirect $accountRedirect
     * @param RedirectFactory $resultRedirectFactory
     * @param RawFactory $resultRawFactory
     * @param SecureHtmlRenderer $secureHtmlRenderer
     * @param Escaper $escaper
     * @param UrlInterface $urlBuilder
     * @param RequestInterface $request
     * @param EventManagerInterface $eventManager
     * @param DataObjectFactory $dataObjectFactory
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        Registry $registry,
        Authenticator $authenticator,
        AccountManager $accountManager,
        Session $customerSession,
        AccountRedirect $accountRedirect,
        RedirectFactory $resultRedirectFactory,
        RawFactory $resultRawFactory,
        SecureHtmlRenderer $secureHtmlRenderer,
        Escaper $escaper,
        UrlInterface $urlBuilder,
        RequestInterface $request,
        EventManagerInterface $eventManager,
        DataObjectFactory $dataObjectFactory,
        CookieManagerInterface $cookieManager,
        CookieMetadataFactory $cookieMetadataFactory,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->registry = $registry;
        $this->authenticator = $authenticator;
        $this->accountManager = $accountManager;
        $this->customerSession = $customerSession;
        $this->accountRedirect = $accountRedirect;
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->resultRawFactory = $resultRawFactory;
        $this->secureHtmlRenderer = $secureHtmlRenderer;
        $this->escaper = $escaper;
        $this->urlBuilder = $urlBuilder;
        $this->request = $request;
        $this->eventManager = $eventManager;
        $this->dataObjectFactory = $dataObjectFactory;
        $this->cookieManager = $cookieManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->logger = $logger;
    }

    /**
     * Start or finish the provider authorization flow.
     *
     * @return ResultInterface
     * @throws NotFoundException
     */
    public function execute(): ResultInterface
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->createRedirect()->setPath('customer/account');
        }

        $code = $this->getProviderCode();
        if ($code === '') {
            throw new NotFoundException(__('Page not found.'));
        }

        try {
            $profile = $this->authenticator->authenticate($code);
        } catch (RedirectException $exception) {
            return $this->createRedirect()->setUrl($exception->getRedirectUrl());
        } catch (LocalizedException $exception) {
            return $this->renderError($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error(
                'The social login authorization failed.',
                ['provider' => $code, 'exception' => $exception]
            );

            return $this->renderError(
                __('Unable to sign in with this provider. Please try again.')
            );
        }

        if (empty($profile->identifier)) {
            return $this->renderError(
                __('The social network did not return an account identifier.')
            );
        }

        try {
            $customer = $this->accountManager->resolve($profile, $code);
        } catch (LocalizedException $exception) {
            return $this->renderError($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error(
                'Unable to resolve the social profile to a customer.',
                ['provider' => $code, 'exception' => $exception]
            );

            return $this->renderError(
                __('Unable to sign in with this provider. Please try again.')
            );
        }

        $this->loginCustomer($customer);

        return $this->renderSuccess();
    }

    /**
     * Retrieve the requested provider code.
     *
     * @return string
     */
    private function getProviderCode(): string
    {
        $code = strtolower(trim((string)$this->request->getParam('type')));

        return $code !== '' && $this->registry->has($code) ? $code : '';
    }

    /**
     * Log the customer in and refresh the private content cache.
     *
     * @param CustomerInterface $customer
     * @return void
     */
    private function loginCustomer(CustomerInterface $customer): void
    {
        $this->customerSession->setCustomerDataAsLoggedIn($customer);
        $this->deleteCacheSessionCookie();
    }

    /**
     * Delete the cache session cookie so that private blocks are refreshed.
     *
     * @return void
     */
    private function deleteCacheSessionCookie(): void
    {
        if (!$this->cookieManager->getCookie(self::CACHE_SESSION_COOKIE)) {
            return;
        }

        $metadata = $this->cookieMetadataFactory->createCookieMetadata();
        $metadata->setPath('/');
        $this->cookieManager->deleteCookie(self::CACHE_SESSION_COOKIE, $metadata);
    }

    /**
     * Render a success response that notifies the opener window.
     *
     * @return Raw
     */
    private function renderSuccess(): Raw
    {
        $script = sprintf(
            '(function (url) {'
            . ' if (window.opener && typeof window.opener.socialCallback === "function") {'
            . ' window.opener.socialCallback(url, window);'
            . ' } else { window.location.replace(url); }'
            . ' }("%s"));',
            $this->escaper->escapeJs($this->getLoginRedirectUrl())
        );

        return $this->createHtmlResult(
            $this->secureHtmlRenderer->renderTag('script', [], $script, false)
        );
    }

    /**
     * Render a user facing error without exposing internal details.
     *
     * @param string $message
     * @return Raw
     */
    private function renderError(string $message): Raw
    {
        $content = '<div class="message message-error">'
            . $this->escaper->escapeHtml($message)
            . '</div>';
        $content .= '<p><a href="'
            . $this->escaper->escapeUrl($this->urlBuilder->getUrl('customer/account/login'))
            . '">'
            . $this->escaper->escapeHtml(__('Return to sign in'))
            . '</a></p>';

        return $this->createHtmlResult($content)->setHttpResponseCode(400);
    }

    /**
     * Build a minimal HTML document for the popup window.
     *
     * @param string $content
     * @return Raw
     */
    private function createHtmlResult(string $content): Raw
    {
        $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="robots" content="noindex"><title></title></head><body>'
            . $content
            . '</body></html>';

        /** @var Raw $result */
        $result = $this->resultRawFactory->create();
        $result->setContents($html);
        $result->setHeader('Content-Type', 'text/html; charset=UTF-8', true);

        return $result;
    }

    /**
     * Resolve the URL the customer is sent to after a successful login.
     *
     * @return string
     */
    private function getLoginRedirectUrl(): string
    {
        $url = $this->urlBuilder->getUrl('customer/account');

        try {
            $accountResult = $this->accountRedirect->getRedirect();
            if ($accountResult instanceof Redirect) {
                $redirectUrl = (string)$accountResult->getUrl();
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
            'social_manager_get_login_redirect',
            ['object' => $redirect, 'request' => $this->request]
        );

        $redirectUrl = $redirect->getData('url');

        return is_string($redirectUrl) && $redirectUrl !== '' ? $redirectUrl : $url;
    }

    /**
     * Check that a stored redirect URL points to the current store.
     *
     * @param string $url
     * @return bool
     */
    private function isSafeRedirectUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if ($host !== null && $host !== false) {
            $baseHost = parse_url($this->urlBuilder->getBaseUrl(), PHP_URL_HOST);

            return is_string($baseHost) && strcasecmp((string)$host, $baseHost) === 0;
        }

        return strpos($url, '/') === 0 && strpos($url, '//') !== 0;
    }

    /**
     * Create a redirect result.
     *
     * @return Redirect
     */
    private function createRedirect(): Redirect
    {
        return $this->resultRedirectFactory->create();
    }
}
