<?php

declare(strict_types=1);

namespace Tests\Unit\Entities;

use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\Thread;
use App\Plugins\TopicDraftPlugin\Entities\TopicDraft;
use PHPUnit\Framework\TestCase;

final class ContentFormatEntityTest extends TestCase
{
    public function testEntitiesDefaultToLegacyAuto(): void
    {
        $post = new Post();
        self::assertSame('legacy_auto', $post->content_format);

        $thread = new Thread();
        self::assertSame('legacy_auto', $thread->content_format);

        $revision = new PostRevision();
        self::assertSame('legacy_auto', $revision->content_format);

        $draft = new TopicDraft();
        self::assertSame('legacy_auto', $draft->content_format);
    }
}
