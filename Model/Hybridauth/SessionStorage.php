<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Model\Hybridauth;

use Hybridauth\Storage\StorageInterface;
use Magento\Customer\Model\Session;

/**
 * Stores Hybridauth state and tokens inside the Magento customer session.
 *
 * Using the Magento session instead of the native PHP session avoids
 * session_start() conflicts with the Magento bootstrap.
 */
class SessionStorage implements StorageInterface
{
    /**
     * Session data key holding the Hybridauth storage namespace.
     */
    private const SESSION_KEY = 'magepow_social_login_hybridauth';

    /**
     * @var Session
     */
    private $customerSession;

    /**
     * @param Session $customerSession
     */
    public function __construct(Session $customerSession)
    {
        $this->customerSession = $customerSession;
    }

    /**
     * Retrieve a value from the storage.
     *
     * @param string $key
     * @return mixed
     */
    public function get($key)
    {
        $data = $this->getStorage();

        return array_key_exists($key, $data) ? $data[$key] : null;
    }

    /**
     * Store a value.
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function set($key, $value)
    {
        $data = $this->getStorage();
        $data[$key] = $value;

        $this->customerSession->setData(self::SESSION_KEY, $data);
    }

    /**
     * Delete a value.
     *
     * @param string $key
     * @return void
     */
    public function delete($key)
    {
        $data = $this->getStorage();
        unset($data[$key]);

        $this->customerSession->setData(self::SESSION_KEY, $data);
    }

    /**
     * Delete all values whose key contains the given fragment.
     *
     * @param string $key
     * @return void
     */
    public function deleteMatch($key)
    {
        $data = $this->getStorage();

        foreach (array_keys($data) as $storedKey) {
            if (strpos((string)$storedKey, $key) !== false) {
                unset($data[$storedKey]);
            }
        }

        $this->customerSession->setData(self::SESSION_KEY, $data);
    }

    /**
     * Clear the storage namespace.
     *
     * @return void
     */
    public function clear()
    {
        $this->customerSession->setData(self::SESSION_KEY, []);
    }

    /**
     * Retrieve the storage namespace as an array.
     *
     * @return array<string, mixed>
     */
    private function getStorage(): array
    {
        $data = $this->customerSession->getData(self::SESSION_KEY);

        return is_array($data) ? $data : [];
    }
}
