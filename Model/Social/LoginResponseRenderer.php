<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\Social;

use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * Builds the minimal popup responses for the social login flow.
 */
class LoginResponseRenderer
{
    /**
     * @param RawFactory $resultRawFactory
     * @param SecureHtmlRenderer $secureHtmlRenderer
     * @param Escaper $escaper
     * @param UrlInterface $urlBuilder
     */
    public function __construct(
        private readonly RawFactory $resultRawFactory,
        private readonly SecureHtmlRenderer $secureHtmlRenderer,
        private readonly Escaper $escaper,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    /**
     * Render a success response that notifies the opener window.
     *
     * @param string $redirectUrl
     * @return Raw
     */
    public function renderSuccess(string $redirectUrl): Raw
    {
        $script = sprintf(
            '(function (url) {'
            . ' if (window.opener && !window.opener.closed) {'
            . ' var event = new CustomEvent("magepow:social-login:success", {detail: {url: url}});'
            . ' window.opener.dispatchEvent(event);'
            . ' window.close();'
            . ' } else { window.location.replace(url); }'
            . ' }("%s"));',
            $this->escaper->escapeJs($redirectUrl)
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
    public function renderError(string $message): Raw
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
}
