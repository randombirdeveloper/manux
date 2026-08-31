<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Api\resources\ThreadResource;
use App\Domain\Entities\Thread;
use App\Http\Pagination\Paginator;

class PaginatorAndResourceTest extends TestCase
{
    public function testPaginatorStructureAndMetaLinks(): void
    {
        $items = ['item1', 'item2', 'item3'];
        $paginator = new Paginator($items, 45, 10, 2);

        $array = $paginator->toArray();

        $this->assertTrue($array['meta']['current_page'] === 2, 'Current page should be 2');
        $this->assertTrue($array['meta']['last_page'] === 5, 'Last page should be 5 for total 45 with 10 per page');
        $this->assertTrue($array['links']['next'] === '?page=3&per_page=10', 'Next link should point to page 3');
        $this->assertTrue($array['links']['prev'] === '?page=1&per_page=10', 'Prev link should point to page 1');
    }

    public function testThreadResourceTransformation(): void
    {
        $thread = new Thread();
        $thread->id = 1;
        $thread->title = 'Test Title';
        $thread->slug = 'test-title';
        $thread->content = 'Test content goes here';
        $thread->category_id = 5;
        $thread->user_id = 2;
        $thread->is_locked = false;

        $res = ThreadResource::toArray($thread);

        $this->assertTrue($res['id'] === 1, 'Thread id should be 1');
        $this->assertTrue($res['title'] === 'Test Title', 'Thread title should match');
        $this->assertTrue($res['category_id'] === 5, 'Category id should match');
        $this->assertTrue($res['is_locked'] === false, 'is_locked should be false boolean');
    }
}
