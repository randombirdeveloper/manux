<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogSlugService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogCategory;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCategoryRepositoryInterface;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BlogCategoryServiceTest extends TestCase
{
    private BlogCategoryRepositoryInterface $categoryRepo;
    private BlogSlugService $slugService;
    private BlogCategoryService $service;

    protected function setUp(): void
    {
        $this->categoryRepo = $this->createMock(BlogCategoryRepositoryInterface::class);
        $this->slugService = $this->createMock(BlogSlugService::class);
        $this->service = new BlogCategoryService($this->categoryRepo, $this->slugService);
    }

    public function testCreateCategoryRequiresName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->createCategory(['name' => '']);
    }

    public function testCreateCategoryValidatesParentExists(): void
    {
        $this->categoryRepo->method('findById')->with(999)->willReturn(null);

        $this->expectException(InvalidArgumentException::class);
        $this->service->createCategory(['name' => 'Subcategory', 'parent_id' => 999]);
    }

    public function testCreateCategorySuccess(): void
    {
        $this->slugService->method('slugify')->with('Technology')->willReturn('technology');
        $this->categoryRepo->method('save')->willReturn(5);

        $category = $this->service->createCategory([
            'name' => 'Technology',
            'color' => '#10b981',
            'display_order' => 1,
        ]);

        self::assertSame(5, $category->getId());
        self::assertSame('technology', $category->getSlug());
        self::assertSame('#10b981', $category->getColor());
    }

    public function testUpdateCategoryCannotBeOwnParent(): void
    {
        $existing = new BlogCategory(10, 'default', null, 'Tech', 'tech', null, '#6366f1', 0, '2026-01-01', '2026-01-01');
        $this->categoryRepo->method('findById')->with(10)->willReturn($existing);

        $this->expectException(InvalidArgumentException::class);
        $this->service->updateCategory(10, ['parent_id' => 10]);
    }

    public function testUpdateCategoryPreventsCycles(): void
    {
        $cat1 = new BlogCategory(1, 'default', null, 'Parent', 'parent', null, '#6366f1', 0, '2026-01-01', '2026-01-01');
        $cat2 = new BlogCategory(2, 'default', 1, 'Child', 'child', null, '#6366f1', 0, '2026-01-01', '2026-01-01');

        $this->categoryRepo->method('findById')->willReturnCallback(function (int $id) use ($cat1, $cat2) {
            return match ($id) {
                1 => $cat1,
                2 => $cat2,
                default => null,
            };
        });

        $this->expectException(InvalidArgumentException::class);
        $this->service->updateCategory(1, ['parent_id' => 2]);
    }

    public function testDeleteCategoryReassignsPosts(): void
    {
        $cat = new BlogCategory(10, 'default', null, 'To Delete', 'to-delete', null, '#6366f1', 0, '2026-01-01', '2026-01-01');
        $target = new BlogCategory(20, 'default', null, 'Target', 'target', null, '#6366f1', 0, '2026-01-01', '2026-01-01');
        $this->categoryRepo->method('findById')->willReturnCallback(function (int $id) use ($cat, $target) {
            return match ($id) {
                10 => $cat,
                20 => $target,
                default => null,
            };
        });

        $this->categoryRepo->expects(self::once())->method('reassignPosts')->with(10, 20);
        $this->categoryRepo->expects(self::once())->method('delete')->with(10)->willReturn(true);

        $res = $this->service->deleteCategory(10, 20);
        self::assertTrue($res);
    }
}
