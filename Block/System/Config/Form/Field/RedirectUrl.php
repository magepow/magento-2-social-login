<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Block\System\Config\Form\Field;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field as FormField;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Escaper;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\Website;
use Magepow\SocialLogin\Api\ConfigurationInterface;
use Psr\Log\LoggerInterface;

/**
 * Displays the provider callback URL as a read only configuration field.
 */
class RedirectUrl extends FormField
{
    /**
     * @param Context $context
     * @param ConfigurationInterface $config
     * @param StoreManagerInterface $storeManager
     * @param Escaper $escaper
     * @param LoggerInterface $logger
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly ConfigurationInterface $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly Escaper $escaper,
        private readonly LoggerInterface $logger,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Render the callback URL input field.
     *
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element): string
    {
        $code = $this->resolveProviderCode($element);
        $url = $this->config->getCallbackUrl($code, $this->resolveStoreId());

        return '<input readonly id="' . $this->escaper->escapeHtmlAttr($element->getHtmlId())
            . '" class="input-text admin__control-text" value="' . $this->escaper->escapeHtmlAttr($url)
            . '" type="text">';
    }

    /**
     * Resolve the provider code from the field configuration path.
     *
     * @param AbstractElement $element
     * @return string
     */
    private function resolveProviderCode(AbstractElement $element): string
    {
        $fieldConfig = $element->getData('field_config');
        $path = is_array($fieldConfig) ? (string)($fieldConfig['path'] ?? '') : '';
        $segments = explode('/', trim($path, '/'));

        return (string)($segments[1] ?? '');
    }

    /**
     * Resolve the store view selected in the configuration scope switcher.
     *
     * @return int|null
     */
    private function resolveStoreId(): ?int
    {
        $storeCode = $this->getRequest()->getParam('store');
        if (is_string($storeCode) && $storeCode !== '') {
            try {
                return (int)$this->storeManager->getStore($storeCode)->getId();
            } catch (\Exception $exception) {
                $this->logger->warning(
                    'Unable to resolve the configuration scope store.',
                    ['store' => $storeCode, 'exception' => $exception]
                );

                return null;
            }
        }

        $websiteCode = $this->getRequest()->getParam('website');
        if (is_string($websiteCode) && $websiteCode !== '') {
            try {
                $website = $this->storeManager->getWebsite($websiteCode);
                if ($website instanceof Website) {
                    return (int)$website->getDefaultStore()->getId();
                }
            } catch (\Exception $exception) {
                $this->logger->warning(
                    'Unable to resolve the configuration scope website.',
                    ['website' => $websiteCode, 'exception' => $exception]
                );
            }
        }

        return null;
    }
}
