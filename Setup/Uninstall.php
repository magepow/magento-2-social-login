<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Setup;

use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\UninstallInterface;

/**
 * Removes the module configuration and database table on uninstall.
 */
class Uninstall implements UninstallInterface
{
    /**
     * @inheritdoc
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function uninstall(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        $setup->startSetup();
        $connection = $setup->getConnection();
        $configTable = $setup->getTable('core_config_data');

        foreach (['sociallogin/%', 'magepow_sociallogin/%'] as $pattern) {
            $connection->delete($configTable, ['path LIKE ?' => $pattern]);
        }

        $socialTable = $setup->getTable('magepow_social_login');
        if ($connection->isTableExists($socialTable)) {
            $connection->dropTable($socialTable);
        }

        $setup->endSetup();
    }
}
