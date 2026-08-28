<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Domain\Entities\User;
use App\Gamification\ReputationEngine;
use App\Moderation\MentionParser;

final class ModerationAndGamificationTest extends TestCase
{
    public function testMentionParserExtractsAndRendersLinks(): void
    {
        $parser = new MentionParser();
        $text = 'Hey @john_doe and @alice! Check out @bob_smith';

        $mentions = $parser->parse($text);
        $this->assertTrue(count($mentions) === 3);
        $this->assertTrue(in_array('john_doe', $mentions, true));
        $this->assertTrue(in_array('alice', $mentions, true));
        $this->assertTrue(in_array('bob_smith', $mentions, true));

        $rendered = $parser->renderLinks('Hello @john_doe!');
        $this->assertTrue(str_contains($rendered, '<a href="/users/john_doe" class="mention-link">@john_doe</a>'));
    }

    public function testReputationEnginePointsAndRankCalculation(): void
    {
        $engine = new ReputationEngine();
        $user = new User();
        $user->reputation = 0;

        $engine->awardPoints($user, ReputationEngine::EVENT_THREAD_CREATED);
        $this->assertTrue($user->reputation === 5);

        $engine->awardPoints($user, ReputationEngine::EVENT_SOLUTION_MARKED);
        $this->assertTrue($user->reputation === 20);

        $this->assertTrue($engine->calculateRank(20) === 'Newcomer');
        $this->assertTrue($engine->calculateRank(150) === 'Active Member');
        $this->assertTrue($engine->calculateRank(250) === 'Senior Contributor');
        $this->assertTrue($engine->calculateRank(600) === 'Master');
        $this->assertTrue($engine->calculateRank(1200) === 'Grand Master');
    }
}
