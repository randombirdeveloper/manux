<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Manux\Extension\RedisInfrastructure\Redlock;

final class ResilienceRedlockTest extends TestCase
{
    public function testRedlockAcquiresAndReleasesLock(): void
    {
        $redlock = new Redlock();
        $resource = 'thread_like_101_user_5';

        $token = $redlock->lock($resource, 5000);
        $this->assertTrue($token !== null, 'Should acquire lock on free resource');

        $secondToken = $redlock->lock($resource, 5000);
        $this->assertTrue($secondToken === null, 'Should fail to acquire lock on already locked resource');

        $released = $redlock->unlock($resource, $token);
        $this->assertTrue($released === true, 'Should successfully release lock with valid token');

        $reAcquired = $redlock->lock($resource, 5000);
        $this->assertTrue($reAcquired !== null, 'Should acquire lock again after previous release');
    }
}
