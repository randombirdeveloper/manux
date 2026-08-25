<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Form\FormBuilder;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Psr7Request;
use App\Table\TableBuilder;
use App\View\ThemeManager;

class AdminPanelComponentsTest
{
    public function testTableBuilderSortableColumnsHeader(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID', null, 'left', true)
            ->addColumn('name', 'Name', null, 'left', false)
            ->addRow(['id' => 1, 'name' => 'Admin']);

        $html = $table->render();

        assert(str_contains($html, "data-sort-key='id'"), 'Table header must contain data-sort-key attribute for sortable column');
        assert(str_contains($html, "sort-icon"), 'Table header must render sort icon');
        assert(!str_contains($html, "data-sort-key='name'"), 'Non-sortable column must not contain data-sort-key attribute');
    }

    public function testFormBuilderCustomCheckboxStyling(): void
    {
        $form = FormBuilder::create('/submit', 'POST')
            ->checkbox('remember', ['label' => 'Remember Me', 'checked' => true]);

        $html = $form->render();

        assert(str_contains($html, 'class=\'custom-checkbox\''), 'Form checkbox must use custom-checkbox CSS class');
        assert(str_contains($html, 'checkbox-wrapper'), 'Form checkbox label wrapper must include checkbox-wrapper class');
    }

    public function testFormBuilderIconInputRendering(): void
    {
        $form = FormBuilder::create('/search', 'GET')
            ->text('q', ['label' => 'Search', 'icon' => 'fa-magnifying-glass']);

        $html = $form->render();

        assert(str_contains($html, 'fa-magnifying-glass'), 'Form text input with icon option must render FontAwesome icon class');
        assert(str_contains($html, 'pl-10'), 'Input element must have pl-10 padding for icon spacing');
    }

    public function testFormBuilderCustomSelectRendering(): void
    {
        $form = FormBuilder::create('/save', 'POST')
            ->select('status', ['active' => 'Active', 'inactive' => 'Inactive'], ['label' => 'Status', 'icon' => 'fa-sliders']);

        $html = $form->render();

        assert(str_contains($html, 'appearance-none'), 'Custom select must use appearance-none class');
        assert(str_contains($html, 'fa-chevron-down'), 'Custom select must render dropdown chevron indicator');
    }

    public function testFormBuilderSearchableSelectRendering(): void
    {
        $form = FormBuilder::create('/save', 'POST')
            ->select('role', ['1' => 'Admin', '2' => 'Editor', '3' => 'Viewer'], [
                'label' => 'Role',
                'searchable' => true,
                'value' => '1',
            ]);

        $html = $form->render();

        assert(str_contains($html, 'data-custom-select'), 'Searchable select must render custom select container with data-custom-select');
        assert(str_contains($html, 'data-select-search'), 'Searchable select must render search input with data-select-search');
        assert(str_contains($html, 'data-select-trigger'), 'Searchable select must render trigger button');
        assert(str_contains($html, 'data-select-dropdown'), 'Searchable select must render dropdown panel');
        assert(str_contains($html, 'data-option-value'), 'Searchable select must render option items with data-option-value');
        assert(str_contains($html, 'data-select-searchable=\'true\''), 'Searchable select container must have data-select-searchable=true');
    }

    public function testFormBuilderMultipleSelectRendering(): void
    {
        $form = FormBuilder::create('/save', 'POST')
            ->select('perms', [
                'read' => 'Read',
                'write' => 'Write',
                'delete' => 'Delete',
            ], [
                'label' => 'Permissions',
                'multiple' => true,
                'searchable' => true,
                'value' => ['read', 'write'],
                'icon' => 'fa-lock',
            ]);

        $html = $form->render();

        assert(str_contains($html, "data-select-multiple='true'"), 'Multiple select must have data-select-multiple=true');
        assert(str_contains($html, 'data-select-clear'), 'Multiple select must have Clear All button');
        assert(str_contains($html, 'data-tag-remove'), 'Multiple select must render tag remove buttons for selected values');
        assert(str_contains($html, 'custom-select-tag'), 'Multiple select must render tags for selected values');
        assert(str_contains($html, 'data-select-footer'), 'Multiple select must render footer with count');
        assert(str_contains($html, '2 selected'), 'Multiple select footer must show correct count');
        assert(str_contains($html, 'fa-lock'), 'Multiple select must render leading icon');
        assert(str_contains($html, "name='perms[]'"), 'Multiple select hidden inputs must use array name syntax');
    }

    public function testFormBuilderMultipleSelectHiddenInputs(): void
    {
        $form = FormBuilder::create('/save', 'POST')
            ->select('tags', [
                'php' => 'PHP',
                'js' => 'JavaScript',
                'py' => 'Python',
            ], [
                'label' => 'Tags',
                'multiple' => true,
                'value' => ['php', 'js'],
            ]);

        $html = $form->render();

        $hiddenCount = substr_count($html, 'data-select-hidden-input');
        assert($hiddenCount === 2, "Multiple select with 2 selected values must produce 2 hidden inputs, got {$hiddenCount}");
    }

    public function testThemeCustomizerPartialRendering(): void
    {
        $themeManager = new ThemeManager();
        $customizerPartial = $themeManager->resolveTemplate('admin/partials/theme-customizer');

        assert(file_exists($customizerPartial), 'Theme customizer partial template must exist in themes/default/admin/partials');

        ob_start();
        include $customizerPartial;
        $html = ob_get_clean();

        assert(str_contains($html, 'data-theme-customizer-toggle'), 'Theme customizer must render toggle button attribute');
        assert(str_contains($html, 'data-theme-mode="dark"'), 'Theme customizer must render dark mode option');
        assert(str_contains($html, 'data-theme-mode="light"'), 'Theme customizer must render light mode option');
        assert(str_contains($html, 'data-theme-accent="crimson"'), 'Theme customizer must render crimson color preset');
        assert(str_contains($html, 'data-theme-accent="emerald"'), 'Theme customizer must render emerald color preset');
        assert(!str_contains($html, '<script>'), 'Theme customizer partial must not contain inline JavaScript');
        assert(!str_contains($html, 'style='), 'Theme customizer partial must not contain inline CSS styles');
    }

    public function testPersistentSidebarHeaderToggle(): void
    {
        $themeManager = new ThemeManager();
        $headerPartial = $themeManager->resolveTemplate('admin/partials/header');

        assert(file_exists($headerPartial), 'Header partial template must exist');

        ob_start();
        include $headerPartial;
        $html = ob_get_clean();

        assert(str_contains($html, 'id="sidebar-toggle-header"'), 'Header must contain sidebar-toggle-header button');
        assert(!str_contains($html, 'id="sidebar-toggle-header" class="md:hidden'), 'Header toggle button must not have md:hidden class so it remains visible when sidebar is offscreen');
    }

    public function testThemeAccentCssVariablesIntegration(): void
    {
        $cssPath = __DIR__ . '/../../public/assets/css/admin.css';
        assert(file_exists($cssPath), 'admin.css file must exist');

        $css = file_get_contents($cssPath);
        assert(str_contains($css, '--brand-primary'), 'admin.css must define --brand-primary CSS variable');
        assert(str_contains($css, 'var(--brand-primary)'), 'admin.css must override brand color utility classes with var(--brand-primary)');
        assert(str_contains($css, 'data-sidebar-state="compact"'), 'admin.css must contain 3-state compact sidebar CSS rules');
    }

    public function testAdminRoleControllerIndexAndEditResponses(): void
    {
        $controller = new AdminRoleController();

        $indexReq = new Psr7Request('GET', '/admin/roles');
        $indexRes = $controller->index($indexReq);
        assert($indexRes->getStatusCode() === 200, 'AdminRoleController::index must return 200 status code');

        $editReq = new Psr7Request('GET', '/admin/roles/edit/1', [], '', ['id' => '1']);
        $editRes = $controller->edit($editReq);
        assert($editRes->getStatusCode() === 200, 'AdminRoleController::edit must return 200 status code');
        assert(str_contains((string)$editRes->getBody(), 'role_id'), 'Edit page must contain role_id form input');

        $storeReq = new Psr7Request('POST', '/admin/roles/permissions', [], '', [], ['role_id' => '1']);
        $storeRes = $controller->store($storeReq);
        assert($storeRes->getStatusCode() === 200, 'AdminRoleController::store must return 200 status code');
    }
}
