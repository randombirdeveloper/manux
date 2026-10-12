<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\Forum\DiscussionIndexRenderer;
use App\View\Components\Forum\ThreadListComponent;
use PHPUnit\Framework\TestCase;

class CategoryPaginationNavigationContractTest extends TestCase
{
    public function testThreadListComponentRendersPaginationWithNavigationAttributesAndControlledScroll(): void
    {
        $component = new ThreadListComponent();
        $threads = [
            (object)['id' => 1, 'title' => 'Thread 1', 'views' => 10, 'created_at' => '2026-01-01'],
            (object)['id' => 2, 'title' => 'Thread 2', 'views' => 20, 'created_at' => '2026-01-02'],
        ];

        $html = $component->render(
            ['presentation' => 'default', 'limit' => 2],
            [
                'threads' => $threads,
                'pagination' => [
                    'page' => 1,
                    'perPage' => 2,
                    'total' => 10,
                    'totalPages' => 5,
                ],
                'category' => (object)['id' => 1, 'slug' => 'tech'],
            ]
        );

        $this->assertStringContainsString("data-pagination-nav='true'", $html);
        $this->assertStringContainsString("hx-swap='outerHTML'", $html);
        $this->assertStringNotContainsString('show:window:top', $html);
        $this->assertStringContainsString("hx-target='#thread-list-region'", $html);
        $this->assertStringContainsString("hx-push-url='true'", $html);
        $this->assertStringContainsString("page=2", $html);
    }

    public function testDiscussionIndexPresentationRendersPaginationWithNavigationAttributesAndControlledScroll(): void
    {
        $component = new ThreadListComponent();
        $threads = [
            (object)['id' => 1, 'title' => 'Topic 1', 'views' => 5, 'created_at' => '2026-01-01', 'is_pinned' => false, 'is_locked' => false],
            (object)['id' => 2, 'title' => 'Topic 2', 'views' => 15, 'created_at' => '2026-01-02', 'is_pinned' => false, 'is_locked' => false],
        ];

        $html = $component->render(
            ['presentation' => 'discussion-index', 'limit' => 2],
            [
                'threads' => $threads,
                'pagination' => [
                    'page' => 1,
                    'perPage' => 2,
                    'total' => 8,
                    'totalPages' => 4,
                ],
                'category' => (object)['id' => 2, 'slug' => 'discussions', 'name' => 'Discussions'],
            ]
        );

        $this->assertStringContainsString("data-pagination-nav='true'", $html);
        $this->assertStringContainsString("hx-swap='outerHTML'", $html);
        $this->assertStringNotContainsString('show:window:top', $html);
        $this->assertStringContainsString("hx-target='#thread-list-region'", $html);
        $this->assertStringContainsString("hx-push-url='true'", $html);
        $this->assertStringContainsString("page=2", $html);
    }

    public function testToolbarFiltersDoNotContainPaginationNavAttributeOrWindowTopSwap(): void
    {
        $component = new ThreadListComponent();
        $threads = [
            (object)['id' => 1, 'title' => 'Thread 1', 'views' => 10, 'created_at' => '2026-01-01'],
        ];

        $html = $component->render(
            ['presentation' => 'default', 'show_filters' => true],
            [
                'threads' => $threads,
                'pagination' => [
                    'page' => 1,
                    'perPage' => 10,
                    'total' => 1,
                    'totalPages' => 1,
                ],
                'category' => (object)['id' => 1, 'slug' => 'general'],
            ]
        );

        $this->assertStringNotContainsString("data-threads-filters' data-pagination-nav", $html);
        $this->assertStringNotContainsString("data-threads-filters hx-swap='outerHTML show:window:top'", $html);
    }
}
