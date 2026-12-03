<?php
/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Magepow\SocialLogin\Test\Unit\Model\Hybridauth;

use Magento\Customer\Model\Session;
use Magepow\SocialLogin\Model\Hybridauth\SessionStorage;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the customer session storage.
 */
class SessionStorageTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    private $sessionData = [];

    /**
     * @var Session|\PHPUnit\Framework\MockObject\MockObject
     */
    private $session;

    /**
     * @var SessionStorage
     */
    private $storage;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->sessionData = [];

        $this->session = $this->createMock(Session::class);
        $this->session->method('getData')
            ->willReturnCallback(
                function (string $key) {
                    return $this->sessionData[$key] ?? null;
                }
            );
        // Session::setData() is handled by SessionManager::__call().
        $this->session->method('__call')
            ->willReturnCallback(
                function (string $method, array $arguments): Session {
                    if ($method === 'setData') {
                        $this->sessionData[(string)$arguments[0]] = $arguments[1];
                    }

                    return $this->session;
                }
            );

        $this->storage = new SessionStorage($this->session);
    }

    /**
     * Verify that a missing value returns null.
     *
     * @return void
     */
    public function testGetReturnsNullForMissingKey(): void
    {
        $this->assertNull($this->storage->get('missing'));
    }

    /**
     * Verify that values can be stored and retrieved.
     *
     * @return void
     */
    public function testSetAndGetRoundTrip(): void
    {
        $this->storage->set('hauth_session.google.token', 'secret');

        $this->assertSame('secret', $this->storage->get('hauth_session.google.token'));
    }

    /**
     * Verify that a single value can be deleted.
     *
     * @return void
     */
    public function testDeleteRemovesOnlyTheRequestedKey(): void
    {
        $this->storage->set('first', 'one');
        $this->storage->set('second', 'two');

        $this->storage->delete('first');

        $this->assertNull($this->storage->get('first'));
        $this->assertSame('two', $this->storage->get('second'));
    }

    /**
     * Verify that matching keys are deleted.
     *
     * @return void
     */
    public function testDeleteMatchRemovesMatchingKeys(): void
    {
        $this->storage->set('hauth_session.google.token', 'one');
        $this->storage->set('hauth_session.google.state', 'two');
        $this->storage->set('other', 'three');

        $this->storage->deleteMatch('hauth_session.google');

        $this->assertNull($this->storage->get('hauth_session.google.token'));
        $this->assertNull($this->storage->get('hauth_session.google.state'));
        $this->assertSame('three', $this->storage->get('other'));
    }

    /**
     * Verify that the storage namespace is cleared.
     *
     * @return void
     */
    public function testClearRemovesEveryValue(): void
    {
        $this->storage->set('first', 'one');
        $this->storage->set('second', 'two');

        $this->storage->clear();

        $this->assertNull($this->storage->get('first'));
        $this->assertNull($this->storage->get('second'));
    }
}
