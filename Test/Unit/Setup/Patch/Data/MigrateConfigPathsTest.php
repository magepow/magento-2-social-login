<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Setup\Patch\Data;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magepow\SocialLogin\Setup\Patch\Data\EncryptProviderSecrets;
use Magepow\SocialLogin\Setup\Patch\Data\MigrateConfigPaths;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the configuration path migration patch.
 */
class MigrateConfigPathsTest extends TestCase
{
    /**
     * Verify that legacy paths are renamed to the prefixed paths.
     *
     * @return void
     */
    public function testApplyRenamesLegacyRows(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $select = $this->createMock(Select::class);
        $resourceConnection = $this->createMock(ResourceConnection::class);

        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->with('core_config_data')->willReturn('core_config_data');
        $connection->method('select')->willReturn($select);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $select->method('limit')->willReturnSelf();
        $connection->method('fetchAll')->with($select)->willReturn(
            [
                [
                    'config_id' => 7,
                    'scope' => 'default',
                    'scope_id' => 0,
                    'path' => 'sociallogin/general/enabled',
                ],
            ]
        );
        $connection->method('fetchOne')->with($select)->willReturn(false);

        $connection->expects($this->once())
            ->method('update')
            ->with(
                'core_config_data',
                ['path' => 'magepow_sociallogin/general/enabled'],
                ['config_id = ?' => 7]
            );
        $connection->expects($this->never())->method('delete');

        $patch = new MigrateConfigPaths($resourceConnection);

        $this->assertSame($patch, $patch->apply());
        $this->assertSame([EncryptProviderSecrets::class], MigrateConfigPaths::getDependencies());
        $this->assertSame([], $patch->getAliases());
    }

    /**
     * Verify that a legacy row is removed when the target path already exists.
     *
     * @return void
     */
    public function testApplyRemovesLegacyRowWhenTargetExists(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $select = $this->createMock(Select::class);
        $resourceConnection = $this->createMock(ResourceConnection::class);

        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturn('core_config_data');
        $connection->method('select')->willReturn($select);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $select->method('limit')->willReturnSelf();
        $connection->method('fetchAll')->willReturn(
            [
                [
                    'config_id' => 8,
                    'scope' => 'websites',
                    'scope_id' => 2,
                    'path' => 'sociallogin/google/is_enabled',
                ],
            ]
        );
        $connection->method('fetchOne')->willReturn(15);

        $connection->expects($this->never())->method('update');
        $connection->expects($this->once())
            ->method('delete')
            ->with('core_config_data', ['config_id = ?' => 8]);

        $patch = new MigrateConfigPaths($resourceConnection);
        $patch->apply();
    }
}
