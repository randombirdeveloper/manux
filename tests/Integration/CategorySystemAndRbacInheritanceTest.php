<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use Tests\Support\AdminCategoryControllerFactory;
use App\Auth\RbacEngine;
use App\Domain\Entities\Category;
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
        $cat->icon = 'ğŸ’»';
        $cat->icon_type = 'emoji';
        $cat->layout_type = 'large';
        $cat->order_position = 1;

        $this->assertTrue($cat->name === 'General Tech');
        $this->assertTrue($cat->icon === 'ğŸ’»');
        $this->assertTrue($cat->layout_type === 'large');
    }

    public function testCategoryListComponentRendersSubcategoriesAndIcons(): void
    {
        $parentCat = new Category();
        $parentCat->id = 1;
        $parentCat->name = 'Parent Category';
        $parentCat->slug = 'parent';
        $parentCat->icon = 'ğŸš€';
        $parentCat->parent_id = null;
        $parentCat->layout_type = 'large';

        $subCat = new Category();
        $subCat->id = 2;
        $subCat->name = 'Child Subcategory';
        $subCat->slug = 'child';
        $subCat->icon = 'âš¡';
        $subCat->parent_id = 1;
        $subCat->layout_type = 'compact';

        $component = new CategoryListComponent();
        $html = $component->render(['title' => 'Forum Categories'], [
            'categories' => [$parentCat, $subCat],
        ]);

        $this->assertTrue(str_contains($html, 'Parent Category'), 'Category list must render parent name');
        $this->assertTrue(str_contains($html, 'Child Subcategory'), 'Category list must render child name');
        $this->assertTrue(str_contains($html, 'ğŸš€'), 'Category list must render left side icon');
    }

    public function testRbacEngineRoleInheritanceAndI18nKeyTranslation(): void
    {
        $rbac = new RbacEngine();

        
        $inheritedForAdmin = $rbac->getInheritedRoleIds(2);
        $this->assertTrue(in_array(3, $inheritedForAdmin, true), 'Admin (2) must inherit Moderator (3) permissions');
        $this->assertTrue(in_array(\App\Domain\Entities\Role::ROLE_MEMBER, $inheritedForAdmin, true), 'Admin (2) must inherit Member permissions');

        
        $labelTr = $rbac->getPermissionLabel('thread.view', 'tr');
        $this->assertTrue(!empty($labelTr), 'Permission key thread.view must resolve localized label in TR');

        $labelEn = $rbac->getPermissionLabel('thread.view', 'en');
        $this->assertTrue(!empty($labelEn), 'Permission key thread.view must resolve localized label in EN');
    }

    public function testAdminCategoryControllerIndexResponse(): void
    {
        $connection = new \App\Database\Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new \App\Database\MigrationRunner($connection))->runUp();
        $em = new \App\Database\EntityManager($connection);
        $controller = AdminCategoryControllerFactory::create($em);
        $res = $controller->index(new Psr7Request('GET', route_path('admin.categories.store')));

        $this->assertSame(200, $res->getStatusCode(), 'Admin category controller index must return status 200');
    }
}
