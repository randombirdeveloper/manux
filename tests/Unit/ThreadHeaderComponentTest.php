<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\Forum\ThreadHeaderComponent;
use PHPUnit\Framework\TestCase;

final class ThreadHeaderComponentTest extends TestCase
{
    public function testMetadataAndDefaultProps(): void
    {
        $component = new ThreadHeaderComponent();

        $this->assertSame('thread-header', $component->getName());
        $this->assertSame('forum', $component->getCategory());
        $this->assertSame('heading', $component->getIcon());

        $defaults = $component->getDefaultProps();
        $this->assertTrue($defaults['show_badges']);
        $this->assertTrue($defaults['show_actions']);
        $this->assertTrue($defaults['show_search']);
    }

    public function testReturnsEmptyStringWhenThreadIsNull(): void
    {
        $component = new ThreadHeaderComponent();
        $html = $component->render([], []);
        $this->assertSame('', $html);
    }

    public function testRendersFollowButtonForAuthenticatedUser(): void
    {
        $_SESSION['user_id'] = 42;

        $component = new ThreadHeaderComponent();
        $thread = (object)[
            'id' => 10,
            'title' => 'Örnek Başlık',
            'slug' => 'ornek-baslik-10',
            'user_id' => 5,
            'author_name' => 'Can',
            'created_at' => '2026-09-12 15:00:00',
            'views' => 120,
        ];
        $category = (object)[
            'id' => 2,
            'name' => 'Genel',
            'slug' => 'genel',
            'color' => '#ef4444',
        ];

        $html = $component->render([], [
            'thread' => $thread,
            'category' => $category,
            'totalReplies' => 5,
            'isSubscribed' => false,
            'isThreadDetail' => true,
        ]);

        $this->assertStringContainsString('data-action=\'follow-thread\'', $html);
        $this->assertStringContainsString('data-subscribed=\'false\'', $html);
        $this->assertStringContainsString('data-follow-label=', $html);
        $this->assertStringContainsString('data-unfollow-label=', $html);

        $htmlSubscribed = $component->render([], [
            'thread' => $thread,
            'category' => $category,
            'totalReplies' => 5,
            'isSubscribed' => true,
            'isThreadDetail' => true,
        ]);

        $this->assertStringContainsString('data-subscribed=\'true\'', $htmlSubscribed);
        $this->assertStringContainsString('is-active', $htmlSubscribed);

        unset($_SESSION['user_id']);
    }

    public function testRendersGuestAuthorWithoutHovercard(): void
    {
        $component = new ThreadHeaderComponent();
        $thread = (object)[
            'id' => 11,
            'title' => 'Misafir Konusu',
            'slug' => 'misafir-konusu-11',
            'user_id' => 0,
            'author_name' => 'MisafirAli',
            'created_at' => '2026-09-12 15:00:00',
            'views' => 10,
        ];
        $category = (object)[
            'id' => 2,
            'name' => 'Genel',
            'slug' => 'genel',
            'color' => '#ef4444',
        ];

        $html = $component->render([], [
            'thread' => $thread,
            'category' => $category,
            'totalReplies' => 0,
            'isSubscribed' => false,
            'isThreadDetail' => true,
        ]);

        $this->assertStringContainsString('MisafirAli', $html);
        $this->assertStringNotContainsString('data-user-card-hover', $html);
        $this->assertStringNotContainsString('data-user-id=\'0\'', $html);
    }
}
