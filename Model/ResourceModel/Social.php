<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\ResourceModel;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magepow\SocialLogin\Api\SocialIdentityRepositoryInterface;

/**
 * Persists the relation between a customer and a social provider identity.
 */
class Social extends AbstractDb implements SocialIdentityRepositoryInterface
{
    /**
     * Status stored for an active social login relation.
     */
    public const STATUS_CONNECTED = 'connected';

    /**
     * @param Context $context
     * @param DateTime $dateTime
     * @param string|null $connectionName
     */
    public function __construct(
        Context $context,
        private readonly DateTime $dateTime,
        ?string $connectionName = null
    ) {
        parent::__construct($context, $connectionName);
    }

    /**
     * Define the main table and its identifier field.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('magepow_social_login', 'social_customer_id');
    }

    /**
     * Retrieve the customer identifier linked to a provider identity.
     *
     * @param string $identifier
     * @param string $providerCode
     * @return int|null
     */
    public function getCustomerIdByIdentifier(string $identifier, string $providerCode): ?int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['customer_id'])
            ->where('social_id = ?', $identifier)
            ->where('type = ?', $providerCode)
            ->limit(1);

        $customerId = $connection->fetchOne($select);

        return $customerId ? (int)$customerId : null;
    }

    /**
     * Link a provider identity to a customer.
     *
     * The relation is updated when the provider identity is already stored for
     * the same provider code so that a re-authentication does not create
     * duplicate rows.
     *
     * @param string $identifier
     * @param int $customerId
     * @param string $providerCode
     * @param bool $passwordEmailSent
     * @return void
     * @throws LocalizedException
     */
    public function link(
        string $identifier,
        int $customerId,
        string $providerCode,
        bool $passwordEmailSent = false
    ): void {
        $connection = $this->getConnection();
        $data = [
            'social_id' => $identifier,
            'customer_id' => $customerId,
            'type' => $providerCode,
            'is_send_password_email' => $passwordEmailSent ? 1 : 0,
            'status' => self::STATUS_CONNECTED,
            'social_created_at' => $this->dateTime->gmtDate(),
        ];

        $linkId = $this->getLinkId($identifier, $providerCode);

        if ($linkId === null) {
            $connection->insert($this->getMainTable(), $data);

            return;
        }

        $connection->update(
            $this->getMainTable(),
            $data,
            ['social_customer_id = ?' => $linkId]
        );
    }

    /**
     * Delete every provider identity linked to a customer.
     *
     * @param int $customerId
     * @return void
     */
    public function unlinkByCustomerId(int $customerId): void
    {
        $this->getConnection()->delete(
            $this->getMainTable(),
            ['customer_id = ?' => $customerId]
        );
    }

    /**
     * Retrieve the primary key of a provider identity.
     *
     * @param string $identifier
     * @param string $providerCode
     * @return int|null
     */
    private function getLinkId(string $identifier, string $providerCode): ?int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['social_customer_id'])
            ->where('social_id = ?', $identifier)
            ->where('type = ?', $providerCode)
            ->limit(1);

        $linkId = $connection->fetchOne($select);

        return $linkId ? (int)$linkId : null;
    }
}
