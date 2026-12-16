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
use Magento\Framework\Encryption\EncryptorInterface;
use Magepow\SocialLogin\Setup\Patch\Data\EncryptProviderSecrets;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the provider secret encryption patch.
 */
class EncryptProviderSecretsTest extends TestCase
{
    /**
     * Verify that plain text secrets are encrypted and encrypted values are skipped.
     *
     * @return void
     */
    public function testApplyEncryptsOnlyPlainTextSecrets(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $select = $this->createMock(Select::class);
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $encryptor = $this->createMock(EncryptorInterface::class);

        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')
            ->with('core_config_data')
            ->willReturn('core_config_data');
        $connection->method('select')->willReturn($select);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $connection->method('fetchAll')->with($select)->willReturnOnConsecutiveCalls(
            [
                ['config_id' => 1, 'value' => 'plain-secret'],
                ['config_id' => 2, 'value' => '0:3:ZW5jcnlwdGVkLXNlY3JldA=='],
                ['config_id' => 3, 'value' => '1:2:0a1b2c3d'],
            ],
            []
        );

        $encryptor->expects($this->once())
            ->method('encrypt')
            ->with('plain-secret')
            ->willReturn('0:3:bmV3LWVuY3J5cHRlZC12YWx1ZQ==');

        $connection->expects($this->once())
            ->method('update')
            ->with(
                'core_config_data',
                ['value' => '0:3:bmV3LWVuY3J5cHRlZC12YWx1ZQ=='],
                ['config_id = ?' => 1]
            );

        $patch = new EncryptProviderSecrets($resourceConnection, $encryptor);

        $this->assertSame($patch, $patch->apply());
        $this->assertSame([], EncryptProviderSecrets::getDependencies());
        $this->assertSame([], $patch->getAliases());
    }

    /**
     * Verify that a configuration without provider secrets is left untouched.
     *
     * @return void
     */
    public function testApplyDoesNothingWhenNoSecretsExist(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $select = $this->createMock(Select::class);
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $encryptor = $this->createMock(EncryptorInterface::class);

        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturn('core_config_data');
        $connection->method('select')->willReturn($select);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $connection->method('fetchAll')->willReturn([]);

        $encryptor->expects($this->never())->method('encrypt');
        $connection->expects($this->never())->method('update');

        $patch = new EncryptProviderSecrets($resourceConnection, $encryptor);
        $patch->apply();
    }
}
