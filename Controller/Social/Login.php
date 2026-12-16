<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Controller\Social;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;
use Magepow\SocialLogin\Api\AccountResolverInterface;
use Magepow\SocialLogin\Api\ProviderRegistryInterface;
use Magepow\SocialLogin\Api\SocialAuthenticatorInterface;
use Magepow\SocialLogin\Model\Customer\LoginService;
use Magepow\SocialLogin\Model\Hybridauth\RedirectException;
use Magepow\SocialLogin\Model\Social\LoginRedirectResolver;
use Magepow\SocialLogin\Model\Social\LoginResponseRenderer;
use Psr\Log\LoggerInterface;

/**
 * Handles the provider authorization start and callback requests.
 *
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 */
class Login implements HttpGetActionInterface
{
    /**
     * @param ProviderRegistryInterface $registry
     * @param SocialAuthenticatorInterface $authenticator
     * @param AccountResolverInterface $accountResolver
     * @param Session $customerSession
     * @param RedirectFactory $resultRedirectFactory
     * @param RequestInterface $request
     * @param LoginService $loginService
     * @param LoginRedirectResolver $redirectResolver
     * @param LoginResponseRenderer $responseRenderer
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ProviderRegistryInterface $registry,
        private readonly SocialAuthenticatorInterface $authenticator,
        private readonly AccountResolverInterface $accountResolver,
        private readonly Session $customerSession,
        private readonly RedirectFactory $resultRedirectFactory,
        private readonly RequestInterface $request,
        private readonly LoginService $loginService,
        private readonly LoginRedirectResolver $redirectResolver,
        private readonly LoginResponseRenderer $responseRenderer,
        private readonly LoggerInterface $logger
    ) {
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
            return $this->responseRenderer->renderError($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error(
                'The social login authorization failed.',
                ['provider' => $code, 'exception' => $exception]
            );

            return $this->responseRenderer->renderError(
                (string)__('Unable to sign in with this provider. Please try again.')
            );
        }

        if (empty($profile->identifier)) {
            return $this->responseRenderer->renderError(
                (string)__('The social network did not return an account identifier.')
            );
        }

        try {
            $customer = $this->accountResolver->resolve($profile, $code);
        } catch (LocalizedException $exception) {
            return $this->responseRenderer->renderError($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error(
                'Unable to resolve the social profile to a customer.',
                ['provider' => $code, 'exception' => $exception]
            );

            return $this->responseRenderer->renderError(
                (string)__('Unable to sign in with this provider. Please try again.')
            );
        }

        $this->loginService->login($customer);

        return $this->responseRenderer->renderSuccess(
            $this->redirectResolver->resolve()
        );
    }

    /**
     * Retrieve the requested provider code.
     *
     * @return string
     */
    private function getProviderCode(): string
    {
        $type = $this->request->getParam('type');
        $code = is_string($type) ? strtolower(trim($type)) : '';

        return $code !== '' && $this->registry->has($code) ? $code : '';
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
