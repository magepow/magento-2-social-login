<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\ResourceModel\Social;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Magepow\SocialLogin\Model\ResourceModel\Social as SocialResource;
use Magepow\SocialLogin\Model\Social;

/**
 * Social login relation collection.
 */
class Collection extends AbstractCollection
{
    /**
     * Define the model and resource model.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Social::class, SocialResource::class);
    }
}
