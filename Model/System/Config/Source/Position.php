<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\System\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Customer pages on which the social login buttons can be displayed.
 */
class Position implements OptionSourceInterface
{
    /**
     * Customer login page.
     */
    public const PAGE_LOGIN = 1;

    /**
     * Customer account creation page.
     */
    public const PAGE_CREATE = 2;

    /**
     * Retrieve the option list.
     *
     * @return array<int, array{value: int, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::PAGE_LOGIN, 'label' => __('Customer login page')],
            ['value' => self::PAGE_CREATE, 'label' => __('Customer create page')],
        ];
    }
}
