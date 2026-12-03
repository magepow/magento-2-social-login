<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model;

use Magento\Framework\Model\AbstractModel;
use Magepow\SocialLogin\Model\ResourceModel\Social as SocialResource;

/**
 * Social login relation entity.
 */
class Social extends AbstractModel
{
    /**
     * Status stored for an active social login relation.
     */
    public const STATUS_CONNECTED = 'connected';

    /**
     * Define the resource model.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(SocialResource::class);
    }
}
