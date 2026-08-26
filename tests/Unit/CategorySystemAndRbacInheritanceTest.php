<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Auth\RbacEngine;
use App\Domain\Entities\Category;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Psr7Request;
use App\View\Components\Forum\CategoryListComponent;

class CategorySystemAndRbacInheritanceTest extends TestCase
{
    public function testCategoryEntityStructureAndFields(): void
    {
        $cat = new Category();
        $cat->name = 'General Tech';
        $cat->slug = 'general-tech';
        $cat->description = 'A short description of general tech';
        $cat->parent_id = null;
        $cat->icon = '💻';
        $cat->icon_type = 'emoji';
        $cat->layout_type = 'large';
        $cat->order_position = 1;

        assert($cat->name === 'General Tech');
        assert($cat->icon === '💻');
        assert($cat->layout_type === 'large');
    }

    public function testCategoryListComponentRendersSubcategoriesAndIcons(): void
    {
        $parentCat = new Category();
        $parentCat->id = 1;
        $parentCat->name = 'Parent Category';
        $parentCat->slug = 'parent';
        $parentCat->icon = '🚀';
        $parentCat->parent_id = null;
        $parentCat->layout_type = 'large';

        $subCat = new Category();
        $subCat->id = 2;
        $subCat->name = 'Child Subcategory';
        $subCat->slug = 'child';
        $subCat->icon = '⚡';
        $subCat->parent_id = 1;
        $subCat->layout_type = 'compact';

        $component = new CategoryListComponent();
        $html = $component->render(['title' => 'Forum Categories'], [
            'categories' => [$parentCat, $subCat],
        ]);

        assert(str_contains($html, 'Parent Category'), 'Category list must render parent name');
        assert(str_contains($html, 'Child Subcategory'), 'Category list must render child name');
        assert(str_contains($html, '🚀'), 'Category list must render left side icon');
    }

    public function testRbacEngineRoleInheritanceAndI18nKeyTranslation(): void
    {
        $rbac = new RbacEngine();

        // Check inheritance map
        $inheritedForAdmin = $rbac->getInheritedRoleIds(2);
        assert(in_array(3, $inheritedForAdmin, true), 'Admin (2) must inherit Moderator (3) permissions');
        assert(in_array(4, $inheritedForAdmin, true), 'Admin (2) must inherit Member (4) permissions');

        // Check i18n key resolution
        $labelTr = $rbac->getPermissionLabel('thread.view', 'tr');
        assert(!empty($labelTr), 'Permission key thread.view must resolve localized label in TR');

        $labelEn = $rbac->getPermissionLabel('thread.view', 'en');
        assert(!empty($labelEn), 'Permission key thread.view must resolve localized label in EN');
    }

    public function testAdminCategoryControllerIndexResponse(): void
    {
        $controller = new AdminCategoryController();
        $res = $controller->index(new Psr7Request('GET', '/admin/categories'));

        assert($res->getStatusCode() === 200, 'Admin category controller index must return status 200');
    }
}
