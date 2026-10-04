<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Form\FormBuilder;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Psr7Request;
use App\Table\TableBuilder;
use App\View\ThemeManager;

class AdminPanelComponentsTest extends TestCase
{
    public function testTableBuilderSortableColumnsHeader(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID', null, 'left', true)
            ->addColumn('name', 'Name', null, 'left', false)
            ->addRow(['id' => 1, 'name' => 'Admin']);

        $html = $table->render();

        $this->assertTrue(str_contains($html, "data-sort-key='id'"), 'Table header must contain data-sort-key attribute for sortable column');
        $this->assertTrue(str_contains($html, "sort-icon"), 'Table header must render sort icon');
        $this->assertTrue(!str_contains($html, "data-sort-key='name'"), 'Non-sortable column must not contain data-sort-key attribute');
    }

    public function testFormBuilderCustomCheckboxStyling(): void
    {
        $form = FormBuilder::create('/submit', 'POST')
            ->checkbox('remember', ['label' => 'Remember Me', 'checked' => true]);

        $html = $form->render();

        $this->assertTrue(str_contains($html, 'class=\'custom-checkbox\''), 'Form checkbox must use custom-checkbox CSS class');
        $this->assertTrue(str_contains($html, 'checkbox-wrapper'), 'Form checkbox label wrapper must include checkbox-wrapper class');
    }

    public function testFormBuilderIconInputRendering(): void
    {
        $form = FormBuilder::create(route_path('search.results'), 'GET')
            ->text('q', ['label' => 'Search', 'icon' => 'fa-magnifying-glass']);

        $html = $form->render();

        $this->assertTrue(str_contains($html, 'fa-magnifying-glass'), 'Form text input with icon option must render FontAwesome icon class');
        $this->assertTrue(str_contains($html, 'admin-field--with-icon'), 'Input element must have admin-field--with-icon class for icon spacing');
    }

    public function testFormBuilderCustomSelectRendering(): void
    {
        $form = FormBuilder::create('/save', 'POST')
            ->select('status', ['active' => 'Active', 'inactive' => 'Inactive'], ['label' => 'Status', 'icon' => 'fa-sliders']);

        $html = $form->render();

        $this->assertTrue(str_contains($html, 'appearance-none'), 'Custom select must use appearance-none class');
        $this->assertTrue(str_contains($html, 'fa-chevron-down'), 'Custom select must render dropdown chevron indicator');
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

        $this->assertTrue(str_contains($html, 'data-custom-select'), 'Searchable select must render custom select container with data-custom-select');
        $this->assertTrue(str_contains($html, 'data-select-search'), 'Searchable select must render search input with data-select-search');
        $this->assertTrue(str_contains($html, 'data-select-trigger'), 'Searchable select must render trigger button');
        $this->assertTrue(str_contains($html, 'data-select-dropdown'), 'Searchable select must render dropdown panel');
        $this->assertTrue(str_contains($html, 'data-option-value'), 'Searchable select must render option items with data-option-value');
        $this->assertTrue(str_contains($html, 'data-select-searchable=\'true\''), 'Searchable select container must have data-select-searchable=true');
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

        $this->assertTrue(str_contains($html, "data-select-multiple='true'"), 'Multiple select must have data-select-multiple=true');
        $this->assertTrue(str_contains($html, 'data-select-clear'), 'Multiple select must have Clear All button');
        $this->assertTrue(str_contains($html, 'data-tag-remove'), 'Multiple select must render tag remove buttons for selected values');
        $this->assertTrue(str_contains($html, 'custom-select-tag'), 'Multiple select must render tags for selected values');
        $this->assertTrue(str_contains($html, 'data-select-footer'), 'Multiple select must render footer with count');
        $this->assertTrue(str_contains($html, '2 selected'), 'Multiple select footer must show correct count');
        $this->assertTrue(str_contains($html, 'fa-lock'), 'Multiple select must render leading icon');
        $this->assertTrue(str_contains($html, "name='perms[]'"), 'Multiple select hidden inputs must use array name syntax');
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
        $this->assertTrue($hiddenCount === 2, "Multiple select with 2 selected values must produce 2 hidden inputs, got {$hiddenCount}");
    }

    public function testThemeCustomizerPartialRendering(): void
    {
        $themeManager = new ThemeManager();
        $customizerPartial = $themeManager->resolveTemplate('admin/partials/theme-customizer');

        $this->assertTrue(file_exists($customizerPartial), 'Theme customizer partial template must exist in themes/default/admin/partials');

        ob_start();
        \App\Core\FileLoader::include($customizerPartial);
        $html = ob_get_clean();

        $this->assertTrue(str_contains($html, 'data-theme-customizer-toggle'), 'Theme customizer must render toggle button attribute');
        $this->assertTrue(str_contains($html, 'data-theme-mode="dark"'), 'Theme customizer must render dark mode option');
        $this->assertTrue(str_contains($html, 'data-theme-mode="light"'), 'Theme customizer must render light mode option');
        $this->assertTrue(str_contains($html, 'data-theme-accent="crimson"'), 'Theme customizer must render crimson color preset');
        $this->assertTrue(str_contains($html, 'data-theme-accent="emerald"'), 'Theme customizer must render emerald color preset');
        $this->assertTrue(!str_contains($html, '<script>'), 'Theme customizer partial must not contain inline JavaScript');
        $this->assertTrue(!str_contains($html, 'style='), 'Theme customizer partial must not contain inline CSS styles');
    }

    public function testPersistentSidebarHeaderToggle(): void
    {
        $themeManager = new ThemeManager();
        $headerPartial = $themeManager->resolveTemplate('admin/partials/header');

        $this->assertTrue(file_exists($headerPartial), 'Header partial template must exist');

        ob_start();
        \App\Core\FileLoader::include($headerPartial);
        $html = ob_get_clean();

        $this->assertTrue(str_contains($html, 'id="sidebar-toggle-header"'), 'Header must contain sidebar-toggle-header button');
        $this->assertTrue(str_contains($html, 'rounded-xl'), 'Header toggle button must use rounded-xl radius to match other header elements');
        $this->assertTrue(str_contains($html, 'id="global-search-results"'), 'Header must contain global-search-results slot for AJAX live search');
        $this->assertTrue(!str_contains($html, 'md:hidden'), 'Header toggle button must be visible on all screen sizes');
    }

    public function testSidebarNoDuplicateToggleButton(): void
    {
        $builder = \App\Navigation\SidebarBuilder::create('dashboard');
        $html = $builder->render();

        $this->assertTrue(!str_contains($html, 'id=\'sidebar-toggle\''), 'Sidebar must NOT contain a duplicate sidebar-toggle button (toggle is only in the header)');
        $this->assertTrue(str_contains($html, 'sidebar-brand-header'), 'Sidebar must have sidebar-brand-header class for compact mode styling');
        $this->assertTrue(str_contains($html, 'user-profile-container'), 'Sidebar must have user-profile-container class for compact mode centering');
    }

    public function testThemeAccentCssVariablesIntegration(): void
    {
        $cssPath = __DIR__ . '/../../themes/default/assets/css/admin/tokens.css';
        $this->assertTrue(file_exists($cssPath), 'admin/tokens.css file must exist');

        $css = file_get_contents($cssPath);
        $this->assertTrue(str_contains($css, '--brand-primary'), 'tokens.css must define --brand-primary CSS variable');
        $this->assertTrue(str_contains($css, '--brand-muted-bg'), 'tokens.css must define --brand-muted-bg CSS variable');
        $this->assertTrue(str_contains($css, '--brand-border'), 'tokens.css must define --brand-border CSS variable');
        $this->assertTrue(str_contains($css, '--brand-shadow'), 'tokens.css must define --brand-shadow CSS variable');
        $this->assertTrue(str_contains($css, 'html.light'), 'tokens.css must contain html.light theme adaptations');
        $this->assertTrue(str_contains($css, 'html.accent-crimson'), 'tokens.css must contain crimson accent preset');
        $this->assertTrue(str_contains($css, 'html.accent-emerald'), 'tokens.css must contain emerald accent preset');
        $this->assertTrue(str_contains($css, 'html.accent-indigo'), 'tokens.css must contain indigo accent preset');
        $this->assertTrue(str_contains($css, 'html.accent-amber'), 'tokens.css must contain amber accent preset');
        $this->assertTrue(str_contains($css, 'html.accent-cyan'), 'tokens.css must contain cyan accent preset');

        $navCssPath = __DIR__ . '/../../themes/default/assets/css/admin/navigation.css';
        $this->assertTrue(file_exists($navCssPath), 'admin/navigation.css file must exist');
        $navCss = $this->loadCssContent($navCssPath);
        $this->assertTrue(str_contains($navCss, 'data-sidebar-state="compact"'), 'navigation.css must contain compact sidebar CSS rules');
        $this->assertTrue(str_contains($navCss, 'data-sidebar-state="hidden"'), 'navigation.css must contain hidden sidebar CSS rules');
        $this->assertTrue(str_contains($navCss, 'data-sidebar-state="expanded"'), 'navigation.css must contain expanded sidebar CSS rules');
    }

    public function testThemeAccentJsFullVariableSync(): void
    {
        $jsPath = __DIR__ . '/../../public/assets/js/admin.js';
        $this->assertTrue(file_exists($jsPath), 'admin.js file must exist');

        $js = file_get_contents($jsPath);
        $this->assertTrue(str_contains($js, '--brand-primary'), 'admin.js must set --brand-primary CSS variable');
        $this->assertTrue(str_contains($js, '--brand-hover'), 'admin.js must set --brand-hover CSS variable');
        $this->assertTrue(str_contains($js, '--brand-muted-bg'), 'admin.js must set --brand-muted-bg CSS variable');
        $this->assertTrue(str_contains($js, '--brand-border'), 'admin.js must set --brand-border CSS variable');
        $this->assertTrue(str_contains($js, '--brand-shadow'), 'admin.js must set --brand-shadow CSS variable');
        $this->assertTrue(str_contains($js, '--brand-ring'), 'admin.js must set --brand-ring CSS variable');
        $this->assertTrue(!str_contains($js, "getElementById('sidebar-toggle')"), 'admin.js must NOT reference removed #sidebar-toggle element');
    }

    public function testFormBuilderCsrfHiddenField(): void
    {
        $form = FormBuilder::create('/save', 'POST')
            ->text('title', ['label' => 'Title']);

        $html = $form->render();

        $this->assertTrue(str_contains($html, 'name="_token"'), 'POST form rendered by FormBuilder must automatically contain CSRF hidden field with name="_token"');
    }

    public function testTranslucentInputBorders(): void
    {
        $form = FormBuilder::create('/save', 'POST')
            ->text('title', ['label' => 'Title']);

        $html = $form->render();

        $this->assertTrue(str_contains($html, 'admin-field'), 'Input fields rendered by FormBuilder must use admin-field class');
    }

    public function testAdminRoleControllerIndexAndEditResponses(): void
    {
        $controller = app(AdminRoleController::class);

        $indexReq = new Psr7Request('GET', route_path('admin.roles'));
        $indexRes = $controller->index($indexReq);
        $this->assertTrue($indexRes->getStatusCode() === 200, 'AdminRoleController::index must return 200 status code');

        $editReq = new Psr7Request('GET', route_path('admin.roles.edit', ['id' => 1]), [], '', ['id' => '1']);
        $editRes = $controller->edit($editReq);
        $this->assertTrue($editRes->getStatusCode() === 200, 'AdminRoleController::edit must return 200 status code');
        $this->assertTrue(str_contains((string)$editRes->getBody(), 'role_id'), 'Edit page must contain role_id form input');

        $storeReq = new Psr7Request('POST', route_path('admin.roles.store'), [], '', [], ['role_id' => '1']);
        $storeRes = $controller->store($storeReq);
        $this->assertTrue($storeRes->getStatusCode() === 302, 'AdminRoleController::store must redirect after persistence');
    }

    public function testCustomSelectDropdownZIndexAndStackingContextElevation(): void
    {
        $form = FormBuilder::create('/save', 'POST')
            ->select('test_role', [
                '1' => 'Role 1',
                '2' => 'Role 2',
            ]);

        $html = $form->render();
        $this->assertTrue(str_contains($html, 'custom-select-dropdown'), 'Dropdown must have custom-select-dropdown class');
        $this->assertTrue(str_contains($html, 'z-[99999]'), 'Dropdown must have z-[99999] class');
        $this->assertFalse(str_contains($html, "style="), 'Dropdown must not use inline styles violating style-src-attr none');

        $cssPath = __DIR__ . '/../../themes/default/assets/css/admin/selects.css';
        $css = $this->loadCssContent($cssPath);
        $this->assertTrue(str_contains($css, '.custom-select-container.custom-select-open'), 'selects.css must define open state for custom select container');
        $this->assertTrue(str_contains($css, '.custom-select-dropdown'), 'selects.css must style custom-select-dropdown');
        $this->assertTrue(str_contains($css, 'z-index: 999999'), 'selects.css must define high z-index for custom-select-dropdown');

        $tokensPath = __DIR__ . '/../../themes/default/assets/css/admin/tokens.css';
        $tokensCss = $this->loadCssContent($tokensPath);
        $this->assertTrue(str_contains($tokensCss, 'z-index: 99999'), 'tokens.css must define elevated z-index utility');
    }

    private function loadCssContent(string $path): string
    {
        if (!file_exists($path)) {
            return '';
        }
        $content = (string)file_get_contents($path);
        $dir = dirname($path);
        if (preg_match_all('/@import\s+(?:url\()?[\'"]?([^\'")]+)[\'"]?\)?\s*;/i', $content, $matches)) {
            foreach ($matches[1] as $import) {
                $resolved = $dir . '/' . $import;
                if (file_exists($resolved)) {
                    $content .= "\n" . $this->loadCssContent($resolved);
                }
            }
        }
        return $content;
    }
}
