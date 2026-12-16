<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Setup\Patch\Data;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;

/**
 * Moves configuration values from the legacy prefix to the module prefix.
 *
 * The configuration path must be prefixed with the vendor and module name.
 * Existing installations may still store values under "sociallogin/%", so
 * this patch renames those rows to "magepow_sociallogin/%".
 */
class MigrateConfigPaths implements DataPatchInterface, PatchRevertableInterface
{
    /**
     * Legacy configuration path prefix.
     */
    private const LEGACY_PREFIX = 'sociallogin';

    /**
     * Current configuration path prefix.
     */
    private const CURRENT_PREFIX = 'magepow_sociallogin';

    /**
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * Rename the legacy configuration rows to the prefixed paths.
     *
     * @return $this
     */
    public function apply()
    {
        $this->migrate(self::LEGACY_PREFIX, self::CURRENT_PREFIX);

        return $this;
    }

    /**
     * Restore the legacy configuration paths.
     *
     * @return void
     */
    public function revert()
    {
        $this->migrate(self::CURRENT_PREFIX, self::LEGACY_PREFIX);
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies(): array
    {
        return [EncryptProviderSecrets::class];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * Move the rows of one path prefix to another path prefix.
     *
     * When a target row already exists for the same scope, the legacy row is
     * removed so that the existing target value is kept.
     *
     * @param string $sourcePrefix
     * @param string $targetPrefix
     * @return void
     */
    private function migrate(string $sourcePrefix, string $targetPrefix): void
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName('core_config_data');
        $select = $connection->select()
            ->from($table, ['config_id', 'scope', 'scope_id', 'path'])
            ->where('path LIKE ?', $sourcePrefix . '/%');

        foreach ($connection->fetchAll($select) as $row) {
            $sourcePath = (string)$row['path'];
            $targetPath = $targetPrefix . substr($sourcePath, strlen($sourcePrefix));
            $scope = (string)$row['scope'];
            $scopeId = (int)$row['scope_id'];

            if ($this->pathExists($connection, $table, $targetPath, $scope, $scopeId)) {
                $connection->delete($table, ['config_id = ?' => (int)$row['config_id']]);
                continue;
            }

            $connection->update(
                $table,
                ['path' => $targetPath],
                ['config_id = ?' => (int)$row['config_id']]
            );
        }
    }

    /**
     * Check whether a configuration path already exists for a scope.
     *
     * @param AdapterInterface $connection
     * @param string $table
     * @param string $path
     * @param string $scope
     * @param int $scopeId
     * @return bool
     */
    private function pathExists(
        AdapterInterface $connection,
        string $table,
        string $path,
        string $scope,
        int $scopeId
    ): bool {
        $select = $connection->select()
            ->from($table, ['config_id'])
            ->where('path = ?', $path)
            ->where('scope = ?', $scope)
            ->where('scope_id = ?', $scopeId)
            ->limit(1);

        $configId = $connection->fetchOne($select);

        return (bool)$configId;
    }
}
