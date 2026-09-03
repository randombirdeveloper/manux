<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\StructuredDataBuilder;
use PHPUnit\Framework\TestCase;

final class StructuredDataBuilderTest extends TestCase
{
    public function testStructuredDataContainsRequiredDiscussionForumPostingFields(): void
    {
        $builder = new StructuredDataBuilder();
        $thread = [
            'id' => 42,
            'title' => 'How to optimize PHPUnit?',
            'username' => 'dev_user',
            'created_at' => '2026-09-01 10:00:00',
            'updated_at' => '2026-09-02 12:00:00',
        ];
        $posts = [
            [
                'id' => 101,
                'content' => 'What are the best flags to optimize PHPUnit test execution?',
                'username' => 'dev_user',
                'created_at' => '2026-09-01 10:00:00',
            ],
            [
                'id' => 102,
                'content' => 'Use memory databases and test isolation.',
                'username' => 'expert_user',
                'created_at' => '2026-09-01 11:00:00',
            ],
        ];

        $schema = $builder->buildThreadPosting($thread, $posts, 'https://forum.test');

        self::assertSame('https://schema.org', $schema['@context']);
        self::assertSame('DiscussionForumPosting', $schema['@type']);
        self::assertSame('https://forum.test/threads/42', $schema['@id']);
        self::assertSame('How to optimize PHPUnit?', $schema['headline']);
        self::assertSame('dev_user', $schema['author']['name']);
        self::assertSame(1, $schema['commentCount']);
        self::assertArrayNotHasKey('acceptedAnswer', $schema);

        $json = $builder->toJson($schema);
        self::assertJson($json);
        self::assertStringContainsString('DiscussionForumPosting', $json);
    }

    public function testStructuredDataIncludesAcceptedAnswerOnlyWhenSolutionIsPresent(): void
    {
        $builder = new StructuredDataBuilder();
        $thread = [
            'id' => 99,
            'title' => 'Solved Question',
            'username' => 'asker',
            'created_at' => '2026-09-01 09:00:00',
        ];
        $posts = [
            [
                'id' => 201,
                'content' => 'My question',
                'username' => 'asker',
                'is_solution' => 0,
            ],
            [
                'id' => 202,
                'content' => 'Here is the verified solution.',
                'username' => 'helper',
                'is_solution' => 1,
                'created_at' => '2026-09-01 09:30:00',
            ],
        ];

        $schema = $builder->buildThreadPosting($thread, $posts, 'https://forum.test');

        self::assertArrayHasKey('acceptedAnswer', $schema);
        self::assertSame('Comment', $schema['acceptedAnswer']['@type']);
        self::assertSame('Here is the verified solution.', $schema['acceptedAnswer']['text']);
        self::assertSame('helper', $schema['acceptedAnswer']['author']['name']);
    }
}
