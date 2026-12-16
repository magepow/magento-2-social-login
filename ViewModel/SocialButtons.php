<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magepow\SocialLogin\Api\ConfigurationInterface;
use Magepow\SocialLogin\Api\ProviderRegistryInterface;
use Magepow\SocialLogin\Model\System\Config\Source\Position;

/**
 * Provides the social login buttons rendered on the customer forms.
 */
class SocialButtons implements ArgumentInterface
{
    /**
     * @param ConfigurationInterface $config
     * @param ProviderRegistryInterface $registry
     * @param UrlInterface $urlBuilder
     * @param RequestInterface $request
     * @param SerializerInterface $jsonSerializer
     */
    public function __construct(
        private readonly ConfigurationInterface $config,
        private readonly ProviderRegistryInterface $registry,
        private readonly UrlInterface $urlBuilder,
        private readonly RequestInterface $request,
        private readonly SerializerInterface $jsonSerializer
    ) {
    }

    /**
     * Check whether the buttons may be displayed on the current page.
     *
     * @return bool
     */
    public function canShow(): bool
    {
        if (!$this->config->isEnabled()) {
            return false;
        }

        $position = $this->getCurrentPosition();

        return in_array($position, $this->config->getDisplayPositions(), true);
    }

    /**
     * Retrieve the enabled and configured provider buttons.
     *
     * @return array<string, array{code: string, label: string, url: string, css_class: string, sort_order: int}>
     */
    public function getButtons(): array
    {
        $buttons = [];

        foreach ($this->registry->all() as $code => $provider) {
            if (!$this->config->isProviderEnabled($code)
                || !$this->config->isProviderConfigured($code)
            ) {
                continue;
            }

            $buttons[$code] = [
                'code' => $code,
                'label' => $provider['label'],
                'url' => $this->getLoginUrl($code),
                'css_class' => $code,
                'sort_order' => $this->config->getSortOrder($code) ?: $provider['sort_order'],
            ];
        }

        uasort(
            $buttons,
            static function (array $left, array $right): int {
                return $left['sort_order'] <=> $right['sort_order'];
            }
        );

        return $buttons;
    }

    /**
     * Build the URL that starts the provider authorization flow.
     *
     * @param string $code
     * @return string
     */
    public function getLoginUrl(string $code): string
    {
        return $this->urlBuilder->getUrl(
            'sociallogin/social/login',
            [
                'type' => $code,
                '_nosid' => true,
                '_secure' => $this->config->isSecure(),
            ]
        );
    }

    /**
     * Build the data-mage-init configuration of a provider button.
     *
     * @param string $code
     * @param string $url
     * @return string
     */
    public function getButtonMageInit(string $code, string $url): string
    {
        return $this->jsonSerializer->serialize(
            [
                'magepowSocialProvider' => [
                    'url' => $url,
                    'label' => $code,
                ],
            ]
        );
    }

    /**
     * Resolve the configured position of the current page.
     *
     * The buttons are only inserted into the customer login and account
     * creation layouts, so the routed action name is enough to tell them
     * apart without relying on methods outside RequestInterface.
     *
     * @return int
     */
    private function getCurrentPosition(): int
    {
        $isCustomerModule = (string)$this->request->getModuleName() === 'customer';

        return $isCustomerModule && (string)$this->request->getActionName() === 'login'
            ? Position::PAGE_LOGIN
            : Position::PAGE_CREATE;
    }
}
