<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\InstantRunoffTallyService;
use PHPUnit\Framework\TestCase;

final class InstantRunoffTallyServiceTest extends TestCase
{
    private InstantRunoffTallyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new InstantRunoffTallyService();
    }

    public function testTallySimpleMajority(): void
    {
        $ballots = [
            1 => [1 => 101, 2 => 102, 3 => 103],
            2 => [1 => 101, 2 => 103, 3 => 102],
            3 => [1 => 102, 2 => 101, 3 => 103],
        ];
        $options = [101, 102, 103];

        $res = $this->service->tally($ballots, $options);
        self::assertSame(101, $res['winner_id']);
        self::assertCount(1, $res['rounds']);
    }

    public function testTallyInstantRunoffElimination(): void
    {
        $ballots = [
            1 => [1 => 101, 2 => 102],
            2 => [1 => 102, 2 => 101],
            3 => [1 => 103, 2 => 102],
            4 => [1 => 103, 2 => 101],
            5 => [1 => 102, 2 => 103],
        ];
        $options = [101, 102, 103];

        $res = $this->service->tally($ballots, $options);
        self::assertNotNull($res['winner_id']);
        self::assertNotEmpty($res['rounds']);
    }
}
