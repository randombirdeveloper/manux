<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\I18n\Translator;
use App\Table\CategoryTableFactory;
use PHPUnit\Framework\TestCase;

final class CategoryTableFactoryPopularTest extends TestCase
{
    public function testCategoryTableRendersPopularBadgeWithoutStaticContextError(): void
    {
        $translator = new Translator();
        $factory = new CategoryTableFactory($translator);

        $cat1 = (object)[
            'id' => 1,
            'name' => 'General Discussion',
            'order_position' => 1,
            'icon' => 'fa-comments',
            'parent_id' => null,
            'depth' => 0,
            'is_popular' => 1,
            'is_active' => 1,
            'layout_type' => 'grid',
            'child_count' => 0,
        ];

        $categories = [$cat1];
        $treeList = [$cat1];

        $table = $factory->createTable($categories, $treeList, [1 => ['public']]);
        $html = $table->render();

        $this->assertStringContainsString('General Discussion', $html);
        $this->assertStringContainsString('fa-fire', $html);
        $this->assertStringContainsString(htmlspecialchars($translator->trans('admin.modules.categories.status_popular')), $html);
    }
}
