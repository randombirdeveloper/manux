<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\Feed\AtomFeedBuilder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

#[Group('seo')]
final class AtomFeedBuilderTest extends TestCase
{
    public function testAtomFeedBuilderProducesWellFormedXmlWithRequiredElements(): void
    {
        $builder = new AtomFeedBuilder();
        $entries = [
            [
                'id' => 'https://example.com/threads/1',
                'title' => 'First Discussion',
                'url' => 'https://example.com/threads/1',
                'updated_at' => '2026-09-01T10:00:00Z',
                'author' => 'Alice',
                'content' => '<p>Hello world</p>',
            ],
            [
                'id' => 'https://example.com/threads/2',
                'title' => 'Second Discussion',
                'url' => 'https://example.com/threads/2',
                'updated_at' => '2026-09-02T12:00:00Z',
                'author' => 'Bob',
                'content' => '<p>Another post</p>',
            ],
        ];

        $xml = $builder->build(
            'https://example.com/feed',
            'Forum Feed',
            'https://example.com',
            'https://example.com/feed',
            $entries,
            'Latest Discussions'
        );

        self::assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        self::assertStringContainsString('<feed xmlns="http://www.w3.org/2005/Atom">', $xml);
        self::assertStringContainsString('<title>Forum Feed</title>', $xml);
        self::assertStringContainsString('<subtitle>Latest Discussions</subtitle>', $xml);

        $parsed = new SimpleXMLElement($xml);
        self::assertSame('Forum Feed', (string)$parsed->title);
        self::assertSame('Latest Discussions', (string)$parsed->subtitle);
        self::assertCount(2, $parsed->entry);
        self::assertSame('First Discussion', (string)$parsed->entry[0]->title);
        self::assertSame('Alice', (string)$parsed->entry[0]->author->name);
    }
}
