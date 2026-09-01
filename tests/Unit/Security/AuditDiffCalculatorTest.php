<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use PHPUnit\Framework\TestCase;
use App\Security\AuditDiffCalculator;

class AuditDiffCalculatorTest extends TestCase
{
    public function testDiffCalculationBetweenStates(): void
    {
        $oldState = [
            'role_id' => 2,
            'status' => 'active',
            'email' => 'user@example.com',
        ];

        $newState = [
            'role_id' => 1,
            'status' => 'active',
            'email' => 'admin@example.com',
        ];

        $diff = AuditDiffCalculator::compute($oldState, $newState);

        $this->assertArrayHasKey('role_id', $diff['before']);
        $this->assertEquals(2, $diff['before']['role_id']);
        $this->assertEquals(1, $diff['after']['role_id']);

        $this->assertArrayHasKey('email', $diff['before']);
        $this->assertEquals('user@example.com', $diff['before']['email']);
        $this->assertEquals('admin@example.com', $diff['after']['email']);

        $this->assertArrayNotHasKey('status', $diff['before']);
    }
}
