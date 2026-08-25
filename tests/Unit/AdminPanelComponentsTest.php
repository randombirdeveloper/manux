<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Form\FormBuilder;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Psr7Request;
use App\Table\TableBuilder;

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
