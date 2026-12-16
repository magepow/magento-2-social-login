<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Setup;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magepow\SocialLogin\Setup\Uninstall;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the module uninstall handler.
 */
class UninstallTest extends TestCase
{
    /**
     * Verify that uninstall removes module configuration and the module table.
     *
     * @return void
     */
    public function testUninstallDeletesConfigurationAndDropsTable(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $setup = $this->createMock(SchemaSetupInterface::class);

        $setup->expects($this->once())->method('startSetup');
        $setup->expects($this->once())->method('endSetup');
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnCallback(
            static function (string $tableName): string {
                return $tableName;
            }
        );

        $deleted = [];
        $connection->expects($this->exactly(2))
            ->method('delete')
            ->willReturnCallback(
                static function (string $table, array $conditions) use (&$deleted): int {
                    $deleted[] = [$table, $conditions];

                    return 1;
                }
            );
        $connection->method('isTableExists')->with('magepow_social_login')->willReturn(true);
        $connection->expects($this->once())->method('dropTable')->with('magepow_social_login');

        $uninstall = new Uninstall();
        $uninstall->uninstall($setup, $this->createMock(ModuleContextInterface::class));

        $this->assertSame(
            [
                ['core_config_data', ['path LIKE ?' => 'sociallogin/%']],
                ['core_config_data', ['path LIKE ?' => 'magepow_sociallogin/%']],
            ],
            $deleted
        );
    }

    /**
     * Verify that uninstall does not drop a table that does not exist.
     *
     * @return void
     */
    public function testUninstallSkipsMissingTable(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $setup = $this->createMock(SchemaSetupInterface::class);

        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnCallback(
            static function (string $tableName): string {
                return $tableName;
            }
        );
        $connection->expects($this->exactly(2))->method('delete');
        $connection->method('isTableExists')->willReturn(false);
        $connection->expects($this->never())->method('dropTable');

        $uninstall = new Uninstall();
        $uninstall->uninstall($setup, $this->createMock(ModuleContextInterface::class));
    }
}
