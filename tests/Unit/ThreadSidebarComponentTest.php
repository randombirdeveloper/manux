<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\Forum\ThreadSidebarComponent;
use PHPUnit\Framework\TestCase;

class ThreadSidebarComponentTest extends TestCase
{
    public function testMetadataAndDefaultProps(): void
    {
        $component = new ThreadSidebarComponent();

        $this->assertSame('thread-sidebar', $component->getName());
        $this->assertSame('forum', $component->getCategory());
        $this->assertSame('table-columns', $component->getIcon());

        $defaults = $component->getDefaultProps();
        $this->assertTrue($defaults['show_summary']);
        $this->assertTrue($defaults['show_participants']);
        $this->assertTrue($defaults['show_headings']);
        $this->assertTrue($defaults['show_similar']);
    }

    public function testReturnsEmptyStringWhenThreadIsNull(): void
    {
        $component = new ThreadSidebarComponent();
        $html = $component->render([], []);
        $this->assertSame('', $html);
    }

    public function testRendersTopicSummaryCard(): void
    {
        $component = new ThreadSidebarComponent();
        $thread = (object)[
            'id' => 101,
            'title' => 'Mikroservis Mimarisi Deneyimleri',
            'user_id' => 45,
            'author_name' => 'Ahmet Yılmaz',
            'created_at' => '2026-09-15 14:30:00',
            'reply_count' => 18,
            'views' => 450,
        ];
        $category = (object)[
            'id' => 5,
            'name' => 'Yazılım ve Teknoloji',
            'color' => '#10b981',
        ];

        $html = $component->render(['show_participants' => false, 'show_headings' => false, 'show_similar' => false], [
            'thread' => $thread,
            'category' => $category,
            'totalReplies' => 18,
        ]);

        $this->assertStringContainsString('sidebar-card--summary', $html);
        $this->assertStringContainsString('Yazılım ve Teknoloji', $html);
        $this->assertStringContainsString('Ahmet Yılmaz', $html);
        $this->assertStringContainsString('18', $html);
        $this->assertStringContainsString('450', $html);
        $this->assertStringContainsString('sidebar-summary__cat-link', $html);
    }

    public function testRendersParticipantsCardWithUniqueUsersAndOpIndicator(): void
    {
        $component = new ThreadSidebarComponent();
        $thread = (object)[
            'id' => 101,
            'user_id' => 1,
            'author_name' => 'ThreadOwner',
            'author_avatar' => 'avatars/owner.png',
        ];
        $posts = [
            (object)['id' => 1, 'user_id' => 1, 'author_name' => 'ThreadOwner', 'author_avatar' => 'avatars/owner.png'],
            (object)['id' => 2, 'user_id' => 2, 'author_name' => 'UserTwo', 'author_avatar' => ''],
            (object)['id' => 3, 'user_id' => 3, 'author_name' => 'UserThree', 'author_avatar' => 'avatars/three.png'],
            (object)['id' => 4, 'user_id' => 2, 'author_name' => 'UserTwo', 'author_avatar' => ''],
        ];

        $html = $component->render(['show_summary' => false, 'show_headings' => false, 'show_similar' => false], [
            'thread' => $thread,
            'posts' => $posts,
        ]);

        $this->assertStringContainsString('sidebar-card--participants', $html);
        $this->assertStringContainsString('sidebar-participants__op-indicator', $html);
        $this->assertStringContainsString('ThreadOwner', $html);
        $this->assertStringContainsString('UserTwo', $html);
        $this->assertStringContainsString('UserThree', $html);
        $this->assertStringContainsString('sidebar-card__badge\'>3</span>', $html);
    }

    public function testRendersTableOfContentsCard(): void
    {
        $component = new ThreadSidebarComponent();
        $thread = (object)['id' => 50, 'title' => 'Örnek Başlık'];
        $posts = [
            (object)['id' => 201, 'author_name' => 'Yazar1', 'is_solution' => false],
            (object)['id' => 202, 'author_name' => 'Yazar2', 'is_solution' => true],
            (object)['id' => 203, 'author_name' => 'Yazar3', 'is_solution' => false],
        ];

        $html = $component->render(['show_summary' => false, 'show_participants' => false, 'show_similar' => false], [
            'thread' => $thread,
            'posts' => $posts,
            'pagination' => ['page' => 1, 'perPage' => 20],
        ]);

        $this->assertStringContainsString('sidebar-card--toc', $html);
        $this->assertStringContainsString('href=\'#post-201\'', $html);
        $this->assertStringContainsString('href=\'#post-202\'', $html);
        $this->assertStringContainsString('href=\'#post-203\'', $html);
        $this->assertStringContainsString('#1', $html);
        $this->assertStringContainsString('#2', $html);
        $this->assertStringContainsString('#3', $html);
        $this->assertStringContainsString('fa-check text-emerald-400', $html);
    }

    public function testRendersSimilarTopicsCard(): void
    {
        $component = new ThreadSidebarComponent();
        $thread = (object)['id' => 50, 'title' => 'Kubernetes Cluster Yönetimi'];
        $similar = [
            (object)['id' => 61, 'title' => 'Docker Swarm vs Kubernetes Karşılaştırması', 'reply_count' => 12],
            (object)['id' => 62, 'title' => 'Production Kubernetes Best Practices', 'reply_count' => 24],
        ];

        $html = $component->render(['show_summary' => false, 'show_participants' => false, 'show_headings' => false], [
            'thread' => $thread,
            'similarTopics' => $similar,
        ]);

        $this->assertStringContainsString('sidebar-card--similar', $html);
        $this->assertStringContainsString('Docker Swarm vs Kubernetes Karşılaştırması', $html);
        $this->assertStringContainsString('Production Kubernetes Best Practices', $html);
        $this->assertStringContainsString('12', $html);
        $this->assertStringContainsString('24', $html);
    }

    public function testSupportsArrayDataStructures(): void
    {
        $component = new ThreadSidebarComponent();
        $thread = [
            'id' => 88,
            'title' => 'Array Yapılı Konu Başlığı',
            'user_id' => 10,
            'author_name' => 'ArrayUser',
            'created_at' => '2026-09-20 10:00:00',
            'reply_count' => 5,
            'views' => 120,
        ];
        $category = [
            'id' => 2,
            'name' => 'Array Kategori',
            'color' => '#f59e0b',
        ];
        $posts = [
            ['id' => 301, 'user_id' => 10, 'author_name' => 'ArrayUser', 'content' => 'Mesaj 1'],
        ];

        $html = $component->render([], [
            'thread' => $thread,
            'category' => $category,
            'posts' => $posts,
        ]);

        $this->assertStringContainsString('sidebar-card--summary', $html);
        $this->assertStringContainsString('Array Kategori', $html);
        $this->assertStringContainsString('ArrayUser', $html);
    }

    public function testRendersTopicSummaryCardForGuestAuthor(): void
    {
        $component = new ThreadSidebarComponent();
        $thread = (object)[
            'id' => 102,
            'title' => 'Misafir Konusu',
            'user_id' => 0,
            'author_name' => 'MisafirZiyaretci',
            'created_at' => '2026-09-15 14:30:00',
            'reply_count' => 0,
            'views' => 12,
        ];
        $category = (object)[
            'id' => 5,
            'name' => 'Yazılım ve Teknoloji',
            'color' => '#10b981',
        ];

        $html = $component->render(['show_participants' => false, 'show_headings' => false, 'show_similar' => false], [
            'thread' => $thread,
            'category' => $category,
            'totalReplies' => 0,
        ]);

        $this->assertStringContainsString('sidebar-card--summary', $html);
        $this->assertStringContainsString('MisafirZiyaretci', $html);
        $this->assertStringNotContainsString('href=\'#\'', $html);
    }
}
