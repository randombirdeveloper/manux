<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\I18n\Translator;
use App\Table\CategoryTableFactory;
use PHPUnit\Framework\TestCase;

final class CategoryTableFactoryVisualTest extends TestCase
{
    public function testRootCategoryDoesNotRenderRootBadge(): void
    {
        $translator = new Translator();
        $factory = new CategoryTableFactory($translator);

        $rootCat = (object)[
            'id' => 1,
            'name' => 'Root Category',
            'order_position' => 1,
            'icon' => 'fa-folder',
            'parent_id' => null,
            'depth' => 0,
            'is_popular' => 0,
            'is_active' => 1,
            'layout_type' => 'large',
            'child_count' => 1,
        ];

        $table = $factory->createTable([$rootCat], [$rootCat], [1 => ['admin']]);
        $html = $table->render();

        $this->assertStringContainsString('Root Category', $html);
        $this->assertStringContainsString('category-table__name-title--root', $html);
        $this->assertStringNotContainsString('category-table__badge-root', $html);
        $this->assertStringNotContainsString($translator->trans('admin.modules.categories.root_badge'), $html);
    }

    public function testSubcategoryRendersIndentationAndConnector(): void
    {
        $translator = new Translator();
        $factory = new CategoryTableFactory($translator);

        $subCat = (object)[
            'id' => 2,
            'name' => 'Child Category',
            'order_position' => 2,
            'icon' => 'fa-comments',
            'parent_id' => 1,
            'depth' => 2,
            'is_popular' => 0,
            'is_active' => 1,
            'layout_type' => 'compact',
            'child_count' => 0,
        ];

        $table = $factory->createTable([$subCat], [$subCat], [2 => ['member']]);
        $html = $table->render();

        $this->assertStringContainsString('Child Category', $html);
        $this->assertStringContainsString('category-depth-2', $html);
        $this->assertStringContainsString('category-table__name-connector', $html);
        $this->assertStringContainsString('└──', $html);
        $this->assertStringContainsString('category-table__name-title--sub', $html);
    }

    public function testLayoutBadgeUsesShortLabelWithLongDescriptionInAccessibleAttributes(): void
    {
        $translator = new Translator();
        $factory = new CategoryTableFactory($translator);

        $compactCat = (object)[
            'id' => 10,
            'name' => 'Compact Cat',
            'order_position' => 1,
            'icon' => 'fa-list',
            'parent_id' => null,
            'depth' => 0,
            'is_popular' => 0,
            'is_active' => 1,
            'layout_type' => 'compact',
            'child_count' => 0,
        ];

        $wideCat = (object)[
            'id' => 11,
            'name' => 'Wide Cat',
            'order_position' => 2,
            'icon' => 'fa-table-cells-large',
            'parent_id' => null,
            'depth' => 0,
            'is_popular' => 0,
            'is_active' => 1,
            'layout_type' => 'large',
            'child_count' => 0,
        ];

        $table = $factory->createTable([$compactCat, $wideCat], [$compactCat, $wideCat], []);
        $html = $table->render();

        $shortCompact = sanitize($translator->trans('admin.modules.categories.layout_compact'));
        $longCompact = sanitize($translator->trans('admin.modules.categories.compact_card'));
        $shortWide = sanitize($translator->trans('admin.modules.categories.layout_wide'));
        $longWide = sanitize($translator->trans('admin.modules.categories.large_card'));

        $this->assertStringContainsString('category-table__layout-badge--compact', $html);
        $this->assertStringContainsString('<span>' . $shortCompact . '</span>', $html);
        $this->assertStringContainsString("title='{$longCompact}'", $html);
        $this->assertStringContainsString("aria-label='{$longCompact}'", $html);

        $this->assertStringContainsString('category-table__layout-badge--wide', $html);
        $this->assertStringContainsString('<span>' . $shortWide . '</span>', $html);
        $this->assertStringContainsString("title='{$longWide}'", $html);
        $this->assertStringContainsString("aria-label='{$longWide}'", $html);
    }

    public function testCategoryTableSemanticClassesAndActionButtons(): void
    {
        $translator = new Translator();
        $factory = new CategoryTableFactory($translator);

        $cat = (object)[
            'id' => 5,
            'name' => 'Community News',
            'order_position' => 3,
            'icon' => 'fa-newspaper',
            'parent_id' => null,
            'depth' => 0,
            'is_popular' => 1,
            'is_active' => 1,
            'layout_type' => 'large',
            'child_count' => 0,
        ];

        $table = $factory->createTable([$cat], [$cat], [5 => ['admin', 'moderator']]);
        $html = $table->render();

        $this->assertStringContainsString('category-table__order', $html);
        $this->assertStringContainsString('category-table__drag-handle', $html);
        $this->assertStringContainsString('category-table__order-badge', $html);
        $this->assertStringContainsString('category-table__order-stepper', $html);
        $this->assertStringContainsString('category-table__icon-badge', $html);
        $this->assertStringContainsString('category-table__badge-popular', $html);
        $this->assertStringContainsString('category-table__parent-select', $html);
        $this->assertStringContainsString('category-table__actions', $html);
        $this->assertStringContainsString('category-table__action-btn--edit', $html);
        $this->assertStringContainsString('category-table__action-btn--delete', $html);
    }
}
