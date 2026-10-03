<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\AvatarIdentityResolver;
use App\View\Components\Forum\ForumStatsComponent;
use App\View\Components\Forum\PostListComponent;
use App\View\Components\Forum\ReplyEditorComponent;
use App\View\Components\Forum\ThreadHeaderComponent;
use App\View\Components\Forum\ThreadSidebarComponent;
use PHPUnit\Framework\TestCase;

final class ThreadHeaderAndLayoutRenovationTest extends TestCase
{
    public function testThreadHeaderComponentRendersEditorialStructure(): void
    {
        $comp = new ThreadHeaderComponent();
        $thread = (object)[
            'id' => 77,
            'title' => 'Kurumsal Forum Mimarisi Rehberi',
            'user_id' => 12,
            'author_name' => 'Kerem Acar',
            'created_at' => '2026-10-01 10:00:00',
            'reply_count' => 14,
            'views' => 920,
            'is_pinned' => true,
            'is_locked' => false,
            'is_solved' => false,
        ];
        $category = (object)[
            'id' => 3,
            'name' => 'Genel Tartışma',
            'color' => '#f43f5e',
        ];

        $html = $comp->render([], [
            'thread' => $thread,
            'category' => $category,
            'totalReplies' => 14,
            'isThreadDetail' => true,
            'postbitOrientation' => 'horizontal',
        ]);

        $this->assertStringContainsString('thread-header-card', $html);
        $this->assertStringContainsString('thread-header-accent', $html);
        $this->assertStringContainsString('Kurumsal Forum Mimarisi Rehberi', $html);
        $this->assertStringContainsString('Kerem Acar', $html);
        $this->assertStringContainsString('Genel Tartışma', $html);
        $this->assertStringContainsString('thread-status-badge--pinned', $html);
        $this->assertStringContainsString('postbit-layout-switch', $html);
        $this->assertStringContainsString('thread-toolbar__search', $html);
    }

    public function testPostListComponentDoesNotRenderDuplicateSwitchToolbar(): void
    {
        $comp = new PostListComponent();
        $thread = (object)[
            'id' => 88,
            'title' => 'Test Konusu',
        ];
        $posts = [
            (object)[
                'id' => 101,
                'thread_id' => 88,
                'user_id' => 1,
                'author_name' => 'TestUser',
                'content' => 'Mesaj icerigi',
                'created_at' => '2026-10-01 10:05:00',
            ],
        ];

        $html = $comp->render([], [
            'thread' => $thread,
            'posts' => $posts,
            'postbitOrientation' => 'horizontal',
        ]);

        $this->assertStringNotContainsString('postbit-layout-toolbar', $html);
        $this->assertStringContainsString('thread-posts-flow', $html);
    }

    public function testForumStatsComponentSupportsCompactMode(): void
    {
        $comp = new ForumStatsComponent();
        $slots = [
            'forumStats' => [
                'threads' => 120,
                'posts' => 1450,
                'members' => 320,
            ],
        ];

        $htmlCompact = $comp->render(['scope' => 'global', 'compact' => true], $slots);
        $this->assertStringContainsString('site-statistics-section--compact', $htmlCompact);
        $this->assertStringContainsString('statistics-shell-compact', $htmlCompact);
        $this->assertStringContainsString('120', $htmlCompact);
        $this->assertStringContainsString('1,450', $htmlCompact);
        $this->assertStringContainsString('320', $htmlCompact);

        $htmlFull = $comp->render(['scope' => 'global', 'compact' => false], $slots);
        $this->assertStringContainsString('site-statistics-section', $htmlFull);
        $this->assertStringNotContainsString('site-statistics-section--compact', $htmlFull);
    }

    public function testThreadSidebarComponentResponsiveMobileToggle(): void
    {
        $comp = new ThreadSidebarComponent();
        $thread = (object)[
            'id' => 10,
            'title' => 'Sidebar Denemesi',
            'user_id' => 2,
            'author_name' => 'Ahmet Can',
            'created_at' => '2026-10-01 11:00:00',
            'reply_count' => 3,
            'views' => 50,
        ];

        $html = $comp->render([], [
            'thread' => $thread,
            'posts' => [],
        ]);

        $this->assertStringContainsString('thread-sidebar-wrapper', $html);
        $this->assertStringContainsString('data-action=\'toggle-thread-sidebar\'', $html);
        $this->assertStringContainsString('id=\'thread-sidebar-content\'', $html);
    }

    public function testReplyEditorComponentRendersCleanForm(): void
    {
        $comp = new ReplyEditorComponent();
        $thread = (object)['id' => 99, 'is_locked' => false];

        $html = $comp->render([], [
            'thread' => $thread,
            'replyAvailability' => ['status' => 'authorized', 'can_reply' => true],
        ]);

        $this->assertStringContainsString('thread-reply-card', $html);
        $this->assertStringContainsString('id=\'reply-form\'', $html);
        $this->assertStringContainsString('id=\'reply-submit-btn\'', $html);
    }
}
