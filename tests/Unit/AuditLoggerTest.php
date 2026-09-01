<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\AuditLog;
use App\Security\AuditLogger;
use PHPUnit\Framework\TestCase;

class AuditLoggerTest extends TestCase
{
    public function testAuditLogCreation(): void
    {
        $mockEm = $this->createMock(EntityStoreInterface::class);
        $mockEm->expects($this->once())
            ->method('save')
            ->with($this->isInstanceOf(AuditLog::class));

        $logger = new AuditLogger($mockEm);
        $log = $logger->log('user.login', 42, ['browser' => 'Firefox'], '192.168.1.1');

        $this->assertEquals('user.login', $log->action);
        $this->assertEquals(42, $log->user_id);
        $this->assertEquals('192.168.1.1', $log->ip_address);
        $this->assertStringContainsString('Firefox', $log->changes_json);
    }
}
