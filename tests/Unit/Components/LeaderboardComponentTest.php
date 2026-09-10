<?php

declare(strict_types=1);

namespace Tests\Unit\Components;

use App\View\Components\Forum\LeaderboardComponent;
use PHPUnit\Framework\TestCase;

class LeaderboardComponentTest extends TestCase
{
    private LeaderboardComponent $component;

    protected function setUp(): void
    {
        parent::setUp();
        $this->component = new LeaderboardComponent();
    }

    public function testMetadata(): void
    {
        $this->assertSame('leaderboard', $this->component->getName());
        $this->assertSame('forum', $this->component->getCategory());
        $this->assertSame('trophy', $this->component->getIcon());
        $this->assertSame([
            'period' => 'all_time',
            'limit' => 5,
            'show_podium' => false,
        ], $this->component->getDefaultProps());
        $this->assertSame([
            'period' => 'select:all_time,monthly,weekly',
            'limit' => 'number',
            'show_podium' => 'boolean',
        ], $this->component->getEditableProps());
    }

    public function testRenderEmptyState(): void
    {
        $html = $this->component->render([], ['leaderboard' => []]);

        $this->assertStringContainsString('card mb-6', $html);
        $this->assertStringContainsString('fa-trophy', $html);
    }

    public function testRenderWithData(): void
    {
        $sampleData = [
            [
                'rank' => 1,
                'user_id' => 10,
                'username' => 'SuperHero',
                'reputation' => 500,
                'threads_count' => 12,
                'posts_count' => 84,
                'rank_title' => 'Master',
                'is_anonymous' => false,
            ],
            [
                'rank' => 2,
                'user_id' => 12,
                'username' => 'AgentSecret',
                'reputation' => 350,
                'threads_count' => 8,
                'posts_count' => 45,
                'rank_title' => 'Pro',
                'is_anonymous' => true,
            ],
            [
                'rank' => 3,
                'user_id' => 15,
                'username' => 'Developer',
                'reputation' => 200,
                'threads_count' => 4,
                'posts_count' => 20,
                'rank_title' => 'Contributor',
                'is_anonymous' => false,
            ],
        ];

        $html = $this->component->render(['show_podium' => true], ['leaderboard' => $sampleData]);

        $this->assertStringContainsString('SuperHero', $html);
        $this->assertStringContainsString('Master', $html);
        $this->assertStringContainsString('AgentSecret', $html);
        $this->assertStringContainsString('Developer', $html);
        $this->assertStringContainsString('fa-crown', $html);
        $this->assertStringContainsString('leaderboard-rank-medal--1', $html);
        $this->assertStringContainsString('leaderboard-rank-medal--2', $html);
        $this->assertStringContainsString('leaderboard-rank-medal--3', $html);
    }
}
