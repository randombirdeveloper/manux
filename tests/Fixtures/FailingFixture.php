<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use PHPUnit\Framework\TestCase;

final class FailingFixture extends TestCase
{
    public function testFailure(): void
    {
        self::assertTrue(false);
    }
}
