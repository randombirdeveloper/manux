<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use PHPUnit\Framework\TestCase;
use App\View\Components\Forum\DiscussionRowRenderer;
use App\View\Components\Forum\ThreadCardRenderer;
use App\View\Components\Forum\PinnedThreadsComponent;
use App\View\Components\Forum\LastTopicsComponent;
use App\View\Components\Forum\ActiveMembersComponent;

final class AvatarPresetRenderingTest extends TestCase
{
    public function testDiscussionRowRendererResolvesPresetAvatar(): void
    {
        $renderer = new DiscussionRowRenderer();
        $thread = (object)[
            'id' => 123,
            'title' => 'Test Thread Title',
            'slug' => 'test-thread-title',
            'author_name' => 'admin',
            'author_avatar' => 'preset:king',
            'reply_count' => 5,
            'views' => 100,
            'created_at' => '2026-09-19 12:00:00',
            'is_pinned' => false,
        ];

        $html = $renderer->renderRow($thread);

        $this->assertStringContainsString('/assets/media/avatars/king.webp', $html);
        $this->assertStringNotContainsString('preset:king', $html);
    }

    public function testThreadCardRendererResolvesPresetAvatar(): void
    {
        $renderer = new ThreadCardRenderer();
        $thread = (object)[
            'id' => 124,
            'title' => 'Card Thread Title',
            'slug' => 'card-thread-title',
            'author_name' => 'ninja_user',
            'author_avatar' => 'preset:ninja',
            'reply_count' => 2,
            'views' => 45,
            'created_at' => '2026-09-19 12:00:00',
            'is_pinned' => false,
            'is_locked' => false,
            'is_solved' => false,
        ];

        $html = $renderer->renderCard($thread);

        $this->assertStringContainsString('/assets/media/avatars/ninja.webp', $html);
        $this->assertStringNotContainsString('preset:ninja', $html);
    }

    public function testPinnedThreadsComponentResolvesPresetAvatar(): void
    {
        $comp = new PinnedThreadsComponent();
        $thread = (object)[
            'id' => 125,
            'title' => 'Pinned Topic',
            'slug' => 'pinned-topic',
            'author_name' => 'samurai_user',
            'avatar' => 'preset:samurai',
            'reply_count' => 10,
            'views' => 500,
            'created_at' => '2026-09-19 12:00:00',
            'is_pinned' => true,
        ];

        $html = $comp->render([], ['pinned_threads' => [$thread]]);

        $this->assertStringContainsString('/assets/media/avatars/samurai.webp', $html);
        $this->assertStringNotContainsString('preset:samurai', $html);
    }

    public function testLastTopicsComponentResolvesPresetAvatar(): void
    {
        $comp = new LastTopicsComponent();
        $thread = (object)[
            'id' => 126,
            'title' => 'Latest Topic',
            'slug' => 'latest-topic',
            'author_name' => 'dragon_master',
            'avatar' => 'preset:dragon',
            'reply_count' => 0,
            'created_at' => '2026-09-19 12:00:00',
        ];

        $html = $comp->render([], ['threads' => [$thread]]);

        $this->assertStringContainsString('/assets/media/avatars/dragon.webp', $html);
        $this->assertStringNotContainsString('preset:dragon', $html);
    }

    public function testActiveMembersComponentResolvesPresetAvatar(): void
    {
        $comp = new ActiveMembersComponent();
        $members = [
            [
                'id' => 99,
                'username' => 'fox_member',
                'avatar' => 'preset:fox',
            ]
        ];

        $html = $comp->render([], ['members' => $members]);

        $this->assertStringContainsString('/assets/media/avatars/fox.webp', $html);
        $this->assertStringNotContainsString('preset:fox', $html);
    }
}
