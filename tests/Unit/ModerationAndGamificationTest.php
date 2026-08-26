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
        assert(count($mentions) === 3);
        assert(in_array('john_doe', $mentions, true));
        assert(in_array('alice', $mentions, true));
        assert(in_array('bob_smith', $mentions, true));

        $rendered = $parser->renderLinks('Hello @john_doe!');
        assert(str_contains($rendered, '<a href="/users/john_doe" class="mention-link">@john_doe</a>'));
    }

    public function testReputationEnginePointsAndRankCalculation(): void
    {
        $engine = new ReputationEngine();
        $user = new User();
        $user->reputation = 0;

        $engine->awardPoints($user, ReputationEngine::EVENT_THREAD_CREATED);
        assert($user->reputation === 5);

        $engine->awardPoints($user, ReputationEngine::EVENT_SOLUTION_MARKED);
        assert($user->reputation === 20);

        assert($engine->calculateRank(20) === 'Newcomer');
        assert($engine->calculateRank(150) === 'Active Member');
        assert($engine->calculateRank(250) === 'Senior Contributor');
        assert($engine->calculateRank(600) === 'Master');
        assert($engine->calculateRank(1200) === 'Grand Master');
    }
}
