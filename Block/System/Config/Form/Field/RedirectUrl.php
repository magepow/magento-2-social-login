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
use Magento\Store\Model\StoreManagerInterface;
use Magepow\SocialLogin\Model\Config;
use Psr\Log\LoggerInterface;

/**
 * Displays the provider callback URL as a read only configuration field.
 */
class RedirectUrl extends FormField
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param Context $context
     * @param Config $config
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     * @param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Config $config,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger,
        array $data = []
    ) {
        $this->config = $config;
        $this->storeManager = $storeManager;
        $this->logger = $logger;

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
        $elementId = explode('_', $element->getHtmlId());
        $code = $elementId[1] ?? '';
        $url = $this->config->getCallbackUrl($code, $this->resolveStoreId());

        return '<input readonly id="' . $this->escapeHtmlAttr($element->getHtmlId())
            . '" class="input-text admin__control-text" value="' . $this->escapeHtmlAttr($url)
            . '" type="text">';
    }

    /**
     * Resolve the store view selected in the configuration scope switcher.
     *
     * @return int|null
     */
    private function resolveStoreId(): ?int
    {
        $storeCode = $this->getRequest()->getParam('store');
        if ($storeCode !== null && $storeCode !== '') {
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
        if ($websiteCode !== null && $websiteCode !== '') {
            try {
                return (int)$this->storeManager->getWebsite($websiteCode)->getDefaultStore()->getId();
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
