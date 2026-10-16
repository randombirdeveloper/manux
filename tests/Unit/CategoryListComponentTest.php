<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\Category;
use App\View\Components\Forum\CategoryListComponent;
use PHPUnit\Framework\TestCase;

class CategoryListComponentTest extends TestCase
{
    public function testMetadataAndDefaultProps(): void
    {
        $comp = new CategoryListComponent();
        self::assertSame('category-list', $comp->getName());
        self::assertSame('forum', $comp->getCategory());
        self::assertSame('folder-tree', $comp->getIcon());

        $defaults = $comp->getDefaultProps();
        self::assertArrayHasKey('scope', $defaults);
        self::assertArrayHasKey('show_subcategories', $defaults);
        self::assertArrayHasKey('show_icons', $defaults);
        self::assertArrayHasKey('title', $defaults);
        self::assertArrayHasKey('layout', $defaults);
        self::assertArrayHasKey('columns', $defaults);
        self::assertArrayHasKey('limit', $defaults);
    }

    public function testRenderCardStructureAndUxElements(): void
    {
        $cat = new Category();
        $cat->id = 101;
        $cat->name = 'General Tech';
        $cat->slug = 'general-tech';
        $cat->description = 'All tech related discussions';
        $cat->icon = 'fa-solid fa-laptop-code';
        $cat->parent_id = null;
        $cat->layout_type = 'large';

        $comp = new CategoryListComponent();
        $html = $comp->render(['title' => 'Forums'], [
            'categories' => [$cat],
            'widget_id' => 'tech-w1',
        ]);

        self::assertStringContainsString('category-card', $html);
        self::assertStringContainsString('category-card__inner', $html);
        self::assertStringContainsString('category-card__icon', $html);
        self::assertStringContainsString('fa-laptop-code', $html);
        self::assertStringContainsString('category-card__content', $html);
        self::assertStringContainsString('General Tech', $html);
        self::assertStringContainsString('All tech related discussions', $html);
        self::assertStringContainsString('category-card__meta', $html);
        self::assertStringContainsString('category-card__meta-item', $html);
        self::assertStringContainsString('category-card__action', $html);
        self::assertStringContainsString('category-card__arrow', $html);
    }

    public function testRenderSubcategoriesAndPills(): void
    {
        $parent = new Category();
        $parent->id = 1;
        $parent->name = 'Main Forum';
        $parent->slug = 'main-forum';
        $parent->parent_id = null;

        $sub1 = new Category();
        $sub1->id = 2;
        $sub1->name = 'Sub 1';
        $sub1->slug = 'sub-1';
        $sub1->parent_id = 1;

        $sub2 = new Category();
        $sub2->id = 3;
        $sub2->name = 'Sub 2';
        $sub2->slug = 'sub-2';
        $sub2->parent_id = 1;

        $sub3 = new Category();
        $sub3->id = 4;
        $sub3->name = 'Sub 3';
        $sub3->slug = 'sub-3';
        $sub3->parent_id = 1;

        $comp = new CategoryListComponent();
        $html = $comp->render([], [
            'categories' => [$parent, $sub1, $sub2, $sub3],
            'widget_id' => 'sub-test',
        ]);

        self::assertStringContainsString('category-card__subcategories', $html);
        self::assertStringContainsString('subcategory-pill', $html);
        self::assertStringContainsString('Sub 1', $html);
        self::assertStringContainsString('Sub 2', $html);
        self::assertStringContainsString('subcategory-pill--more', $html);
    }

    public function testRenderCompactModifier(): void
    {
        $cat = new Category();
        $cat->id = 55;
        $cat->name = 'Compact Category';
        $cat->slug = 'compact-cat';
        $cat->parent_id = null;
        $cat->layout_type = 'compact';

        $comp = new CategoryListComponent();
        $html = $comp->render([], [
            'categories' => [$cat],
            'widget_id' => 'compact-test',
        ]);

        self::assertStringContainsString('category-card--compact', $html);
    }

    public function testRenderGridAndListLayoutClasses(): void
    {
        $comp = new CategoryListComponent();

        $htmlList = $comp->render(['layout' => 'list'], [
            'categories' => [],
            'widget_id' => 'list-w',
        ]);
        self::assertStringContainsString('category-grid--list', $htmlList);
        self::assertStringContainsString('category-grid--cols-1', $htmlList);
        self::assertStringContainsString('data-category-view=\'single\'', $htmlList);

        $htmlCols2 = $comp->render(['columns' => 2], [
            'categories' => [],
            'widget_id' => 'cols2-w',
        ]);
        self::assertStringContainsString('category-grid--cols-2', $htmlCols2);
        self::assertStringContainsString('data-category-view=\'double\'', $htmlCols2);

        $htmlCols3 = $comp->render(['columns' => 3], [
            'categories' => [],
            'widget_id' => 'cols3-w',
        ]);
        self::assertStringContainsString('category-grid--cols-2', $htmlCols3);
        self::assertStringNotContainsString('category-grid--cols-3', $htmlCols3);
    }

    public function testRenderCategoryWithPostCount(): void
    {
        $cat = new Category();
        $cat->id = 77;
        $cat->name = 'Active Category';
        $cat->slug = 'active-cat';
        $cat->threads_count = 5;
        $cat->posts_count = 42;

        $comp = new CategoryListComponent();
        $html = $comp->render([], [
            'categories' => [$cat],
            'widget_id' => 'posts-test',
        ]);

        self::assertStringContainsString('category-card__meta-item--topics', $html);
        self::assertStringContainsString('category-card__meta-item--posts', $html);
        self::assertStringContainsString('42', $html);
    }

    public function testRenderUniformColorWithoutPaletteVariance(): void
    {
        $cat1 = new Category();
        $cat1->id = 1;
        $cat1->name = 'Cat One';
        $cat1->slug = 'cat-one';

        $cat2 = new Category();
        $cat2->id = 2;
        $cat2->name = 'Cat Two';
        $cat2->slug = 'cat-two';

        $comp = new CategoryListComponent();
        $html = $comp->render([], [
            'categories' => [$cat1, $cat2],
            'widget_id' => 'uniform-test',
        ]);

        self::assertStringNotContainsString('--category-accent: #3b82f6', $html);
        self::assertStringNotContainsString('--category-accent: #10b981', $html);
        self::assertStringNotContainsString('--category-accent: #f59e0b', $html);
        self::assertStringContainsString('class=\'category-card__icon\'', $html);
    }

    public function testRenderShowcaseVariantSeparationAndLinks(): void
    {
        $compCat = new Category();
        $compCat->id = 1;
        $compCat->name = 'Serbest Kürsü';
        $compCat->slug = 'serbest-kursu';
        $compCat->icon = 'fa-solid fa-comments';
        $compCat->homepage_variant = 'standard';
        $compCat->show_on_homepage = true;
        $compCat->homepage_order = 1;
        $compCat->homepage_label = 'Popüler';

        $animeCat = new Category();
        $animeCat->id = 2;
        $animeCat->name = 'One Piece';
        $animeCat->slug = 'one-piece';
        $animeCat->image = '/uploads/anime/one-piece-cover.webp';
        $animeCat->homepage_variant = 'anime';
        $animeCat->show_on_homepage = true;
        $animeCat->homepage_order = 2;

        $comp = new CategoryListComponent();
        $html = $comp->render(['scope' => 'showcase'], [
            'categories' => [$compCat, $animeCat],
            'widget_id' => 'showcase-w1',
        ]);

        self::assertStringContainsString('category-showcase', $html);
        self::assertStringContainsString('category-showcase__section', $html);
        self::assertStringContainsString('Serbest Kürsü', $html);
        self::assertStringContainsString('One Piece', $html);
        self::assertStringContainsString('category-card--anime', $html);
        self::assertStringContainsString('category-card__cover', $html);
        self::assertStringContainsString('category-card__badge', $html);
        self::assertStringContainsString('Popüler', $html);
        self::assertStringContainsString('category-showcase__footer', $html);
        self::assertStringContainsString('/categories', $html);

        self::assertStringNotContainsString('category-header-card--with-banner', $html);
        self::assertStringNotContainsString('category-card--visual', $html);
    }

    public function testRenderArchiveModeHasSearchAndFilterPills(): void
    {
        $cat1 = new Category();
        $cat1->id = 10;
        $cat1->name = 'Genel Tartışma';
        $cat1->slug = 'genel-tartisma';
        $cat1->section_key = 'community';
        $cat1->order_position = 1;

        $cat2 = new Category();
        $cat2->id = 20;
        $cat2->name = 'Yazılım ve Kodlama';
        $cat2->slug = 'yazilim';
        $cat2->section_key = 'technology';
        $cat2->order_position = 2;

        $comp = new CategoryListComponent();
        $html = $comp->render(['scope' => 'all'], [
            'categories' => [$cat1, $cat2],
            'widget_id' => 'archive-w1',
            'is_categories' => true,
        ]);

        self::assertStringContainsString('category-archive-search', $html);
        self::assertStringContainsString('categoryArchiveSearchInput', $html);
        self::assertStringContainsString('category-filter-pill', $html);
        self::assertStringContainsString('category-group__collapse-btn', $html);
        self::assertStringContainsString('category-group__count', $html);
        self::assertStringContainsString('category-section__header', $html);
        self::assertStringContainsString('category-group__body', $html);
        self::assertStringContainsString('data-group-header-toggle=\'true\'', $html);
        self::assertStringContainsString('Genel Tartışma', $html);
        self::assertStringContainsString('Yazılım ve Kodlama', $html);
    }

    public function testRenderArchiveModeContractAndNoInlineScript(): void
    {
        $cat1 = new Category();
        $cat1->id = 10;
        $cat1->name = 'Genel Tartışma';
        $cat1->slug = 'genel-tartisma';
        $cat1->section_key = 'community';
        $cat1->order_position = 1;

        $cat2 = new Category();
        $cat2->id = 20;
        $cat2->name = 'Yazılım ve Kodlama';
        $cat2->slug = 'yazilim';
        $cat2->section_key = 'technology';
        $cat2->order_position = 2;

        $comp = new CategoryListComponent();
        $html1 = $comp->render(['scope' => 'all'], [
            'categories' => [$cat1, $cat2],
            'widget_id' => 'widget-alpha',
            'is_categories' => true,
        ]);

        $html2 = $comp->render(['scope' => 'all'], [
            'categories' => [$cat1, $cat2],
            'widget_id' => 'widget-beta',
            'is_categories' => true,
        ]);

        self::assertStringNotContainsString('<script', $html1);
        self::assertStringNotContainsString('initCatFilter', $html1);

        self::assertStringContainsString('data-category-filter-root', $html1);
        self::assertStringContainsString('data-category-filter-search', $html1);
        self::assertStringContainsString('data-category-filter-clear', $html1);
        self::assertStringContainsString('data-category-filter-empty', $html1);

        self::assertStringContainsString('aria-pressed=\'true\'', $html1);
        self::assertStringContainsString('aria-pressed=\'false\'', $html1);
        self::assertStringContainsString('aria-live=\'polite\'', $html1);

        self::assertStringContainsString('id=\'categoryArchiveSearchInput-widget-alpha\'', $html1);
        self::assertStringContainsString('id=\'categoryArchiveSearchClear-widget-alpha\'', $html1);
        self::assertStringContainsString('id=\'categoryArchiveSearchInput-widget-beta\'', $html2);
        self::assertStringContainsString('id=\'categoryArchiveSearchClear-widget-beta\'', $html2);
    }

    public function testCategoryTableFactoryShowcaseBadges(): void
    {
        $translator = $this->createMock(\App\I18n\Translator::class);
        $translator->method('trans')->willReturnCallback(fn ($key) => $key);

        $cat = new Category();
        $cat->id = 42;
        $cat->name = 'Jujutsu Kaisen';
        $cat->slug = 'jujutsu-kaisen';
        $cat->show_on_homepage = true;
        $cat->homepage_order = 5;

        $factory = new \App\Table\CategoryTableFactory($translator);
        $table = $factory->createTable([$cat], [$cat], []);
        $html = $table->render();

        self::assertStringContainsString('category-table__badge-showcase', $html);
        self::assertStringContainsString('admin.modules.categories.showcase_badge #5', $html);
    }
}
