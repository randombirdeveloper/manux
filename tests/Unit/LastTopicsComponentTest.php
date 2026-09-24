<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\Forum\LastTopicsComponent;
use App\View\ViewModels\ThreadListItemView;
use PHPUnit\Framework\TestCase;

class LastTopicsComponentTest extends TestCase
{
    private LastTopicsComponent $component;

    protected function setUp(): void
    {
        parent::setUp();
        $this->component = new LastTopicsComponent();
    }

    public function testComponentMetadata(): void
    {
        $this->assertSame('last-topics', $this->component->getName());
        $this->assertSame('forum', $this->component->getCategory());
        $this->assertSame('clock-rotate-left', $this->component->getIcon());
        $this->assertSame(['title' => '', 'limit' => 8, 'manual_order' => []], $this->component->getDefaultProps());
        $this->assertSame(['title' => 'text', 'limit' => 'number', 'manual_order' => 'sortable-list'], $this->component->getEditableProps());
    }

    public function testRenderEmptyState(): void
    {
        $html = $this->component->render([], ['threads' => []]);

        $this->assertStringContainsString('class=\'panel last-topics\'', $html);
        $this->assertStringContainsString('last-topics__empty', $html);
        $this->assertStringContainsString('last-topics__view-all', $html);
    }

    public function testRenderWithThreads(): void
    {
        $thread1 = new ThreadListItemView(
            id: 101,
            title: 'Welcome to the New Community',
            slug: 'welcome-to-the-new-community',
            categoryId: 2,
            userId: 1,
            authorName: 'Alex Admin',
            authorAvatar: 'https://example.com/avatar1.jpg',
            replyCount: 15,
            views: 120,
            prefixId: null,
            prefixName: null,
            prefixBg: null,
            prefixColor: null,
            isPinned: false,
            isLocked: false,
            isSolved: false,
            createdAt: '2026-09-09 10:00:00',
            updatedAt: '2026-09-09 10:30:00',
            lastPostAuthor: 'Alex Admin',
            categoryName: 'General Discussion',
            categorySlug: 'general-discussion'
        );

        $thread2 = new ThreadListItemView(
            id: 102,
            title: 'Feedback and Suggestions',
            slug: 'feedback-and-suggestions',
            categoryId: 3,
            userId: 2,
            authorName: 'Sarah Member',
            authorAvatar: '',
            replyCount: 3,
            views: 45,
            prefixId: null,
            prefixName: null,
            prefixBg: null,
            prefixColor: null,
            isPinned: false,
            isLocked: false,
            isSolved: false,
            createdAt: '2026-09-08 18:00:00',
            updatedAt: '2026-09-08 19:00:00',
            lastPostAuthor: 'Sarah Member',
            categoryName: 'Feedback',
            categorySlug: 'feedback'
        );

        $html = $this->component->render(['title' => 'Fresh Discussions'], ['threads' => [$thread1, $thread2]]);

        $this->assertStringContainsString('Fresh Discussions', $html);
        $this->assertStringContainsString('Welcome to the New Community', $html);
        $this->assertStringContainsString('General Discussion', $html);
        $this->assertStringContainsString('Alex Admin', $html);
        $this->assertStringContainsString('https://example.com/avatar1.jpg', $html);

        $this->assertStringContainsString('Feedback and Suggestions', $html);
        $this->assertStringContainsString('Feedback', $html);
        $this->assertStringContainsString('Sarah Member', $html);
        $this->assertStringContainsString('avatar-fallback', $html);
        $this->assertStringContainsString('SA', $html);

        $this->assertStringContainsString('welcome-to-the-new-community-101', $html);
        $this->assertStringContainsString('feedback-and-suggestions-102', $html);
        $this->assertStringContainsString('last-topics__view-all', $html);
    }

    public function testRenderRespectsLimitProp(): void
    {
        $threads = [];
        for ($i = 1; $i <= 5; $i++) {
            $threads[] = new ThreadListItemView(
                id: $i,
                title: "Thread {$i}",
                slug: "thread-{$i}",
                categoryId: 1,
                userId: $i,
                authorName: "User {$i}",
                authorAvatar: '',
                replyCount: $i,
                views: $i * 10,
                prefixId: null,
                prefixName: null,
                prefixBg: null,
                prefixColor: null,
                isPinned: false,
                isLocked: false,
                isSolved: false,
                createdAt: '2026-09-09 10:00:00',
                updatedAt: '2026-09-09 10:00:00',
                lastPostAuthor: "User {$i}",
                categoryName: 'General',
                categorySlug: 'general'
            );
        }

        $html = $this->component->render(['limit' => 2], ['threads' => $threads]);

        $this->assertStringContainsString('Thread 1', $html);
        $this->assertStringContainsString('Thread 2', $html);
        $this->assertStringNotContainsString('Thread 3', $html);
    }
}
