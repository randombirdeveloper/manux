<?php

declare(strict_types=1);

namespace Tests\Unit\Discovery;

use App\Modules\Discovery\Application\Service\FeedScoringEngine;
use PHPUnit\Framework\TestCase;

class FeedScoringEngineTest extends TestCase
{
    private FeedScoringEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new FeedScoringEngine();
    }

    public function testExplicitCategoryPreferenceBoostsScore(): void
    {
        $topic = [
            'thread_id' => 1,
            'category_id' => 5,
            'author_id' => 10,
            'reply_count' => 5,
            'view_count' => 100,
            'like_count' => 2,
            'thread_created_at' => date('Y-m-d H:i:s'),
        ];

        $contextWithPref = [
            'learn_from_behavior' => false,
            'followed_categories' => [5],
            'category_affinities' => [],
            'subscribed_authors' => [],
            'subscribed_threads' => [],
        ];

        $contextWithoutPref = [
            'learn_from_behavior' => false,
            'followed_categories' => [99],
            'category_affinities' => [],
            'subscribed_authors' => [],
            'subscribed_threads' => [],
        ];

        $scoreWithPref = $this->engine->calculateScore($topic, $contextWithPref);
        $scoreWithoutPref = $this->engine->calculateScore($topic, $contextWithoutPref);

        self::assertGreaterThan($scoreWithoutPref, $scoreWithPref);
        self::assertGreaterThanOrEqual(0.0, $scoreWithPref);
        self::assertLessThanOrEqual(1.0, $scoreWithPref);
    }

    public function testBehaviorLearningDisabledExcludesBehaviorWeight(): void
    {
        $topic = [
            'thread_id' => 1,
            'category_id' => 3,
            'author_id' => 10,
            'reply_count' => 0,
            'view_count' => 0,
            'like_count' => 0,
            'thread_created_at' => '2020-01-01 00:00:00', 
        ];

        $contextLearningOn = [
            'learn_from_behavior' => true,
            'followed_categories' => [],
            'category_affinities' => [3 => 10.0], 
            'subscribed_authors' => [],
            'subscribed_threads' => [],
        ];

        $contextLearningOff = [
            'learn_from_behavior' => false,
            'followed_categories' => [],
            'category_affinities' => [3 => 10.0],
            'subscribed_authors' => [],
            'subscribed_threads' => [],
        ];

        $scoreOn = $this->engine->calculateScore($topic, $contextLearningOn);
        $scoreOff = $this->engine->calculateScore($topic, $contextLearningOff);

        
        self::assertGreaterThan($scoreOff, $scoreOn);
        self::assertEqualsWithDelta(0.25, $scoreOn, 0.05);
        self::assertEqualsWithDelta(0.0, $scoreOff, 0.05);
    }

    public function testRecencyDecay(): void
    {
        $freshTopic = [
            'thread_id' => 1,
            'category_id' => 1,
            'author_id' => 1,
            'reply_count' => 0,
            'view_count' => 0,
            'like_count' => 0,
            'thread_created_at' => date('Y-m-d H:i:s'),
        ];

        $oldTopic = [
            'thread_id' => 2,
            'category_id' => 1,
            'author_id' => 1,
            'reply_count' => 0,
            'view_count' => 0,
            'like_count' => 0,
            'thread_created_at' => date('Y-m-d H:i:s', time() - (30 * 86400)), 
        ];

        $context = [
            'learn_from_behavior' => false,
            'followed_categories' => [],
            'category_affinities' => [],
            'subscribed_authors' => [],
            'subscribed_threads' => [],
        ];

        $freshScore = $this->engine->calculateScore($freshTopic, $context);
        $oldScore = $this->engine->calculateScore($oldTopic, $context);

        self::assertGreaterThan($oldScore, $freshScore);
    }
}
