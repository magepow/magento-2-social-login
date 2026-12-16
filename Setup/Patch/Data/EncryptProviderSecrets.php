<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Setup\Patch\Data;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Encrypts provider secrets that were stored in plain text by earlier versions.
 *
 * Version 2.0.0 uses the encrypted configuration backend model for every
 * application secret. Existing installations may still contain plain text
 * values, so this patch converts them before the configuration is read again.
 */
class EncryptProviderSecrets implements DataPatchInterface
{
    /**
     * Configuration path patterns of the provider secrets.
     *
     * The legacy pattern is still handled so that the values are encrypted
     * before the configuration path migration patch moves them.
     */
    private const CONFIG_PATH_PATTERNS = [
        'sociallogin/%/app_secret',
        'magepow_sociallogin/%/app_secret',
    ];

    /**
     * Format of a value produced by the Magento encryptor.
     *
     * Encrypted values start with the key version and the cipher version,
     * for example "0:3:..." or "1:2:...". Plain text secrets never use this
     * shape, so the pattern is a reliable marker.
     */
    private const ENCRYPTED_VALUE_PATTERN = '/^\d+:\d+:/';

    /**
     * @param ResourceConnection $resourceConnection
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * Encrypt every provider secret that is still stored as plain text.
     *
     * @return $this
     */
    public function apply()
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName('core_config_data');

        foreach (self::CONFIG_PATH_PATTERNS as $pattern) {
            $select = $connection->select()
                ->from($table, ['config_id', 'value'])
                ->where('path LIKE ?', $pattern)
                ->where('value IS NOT NULL')
                ->where('value != ?', '');

            foreach ($connection->fetchAll($select) as $row) {
                $value = (string)$row['value'];

                if (preg_match(self::ENCRYPTED_VALUE_PATTERN, $value) === 1) {
                    continue;
                }

                $connection->update(
                    $table,
                    ['value' => $this->encryptor->encrypt($value)],
                    ['config_id = ?' => (int)$row['config_id']]
                );
            }
        }

        return $this;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
