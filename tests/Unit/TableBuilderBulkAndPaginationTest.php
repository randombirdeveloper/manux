<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Table\TableBuilder;

class TableBuilderBulkAndPaginationTest
{
    public function testEnableBulkActionsInjectsMasterAndRowCheckboxes(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->addColumn('title', 'Title')
            ->setRows([
                ['id' => 1, 'title' => 'First Post'],
                ['id' => 2, 'title' => 'Second Post'],
            ])
            ->enableBulkActions('/admin/posts/bulk');

        $html = $table->render();

        assert(str_contains($html, 'data-bulk-master'));
        assert(str_contains($html, 'data-bulk-row'));
        assert(str_contains($html, 'value=\'1\''));
        assert(str_contains($html, 'value=\'2\''));
        assert(str_contains($html, 'data-bulk-bar'));
        assert(str_contains($html, 'table-bulk.css'));
        assert(str_contains($html, 'table-bulk.js'));
    }

    public function testCustomBulkActionOptionsRenderInSelectDropdown(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->addColumn('username', 'User')
            ->setRows([
                ['id' => 10, 'username' => 'john_doe'],
            ])
            ->enableBulkActions('/admin/users/bulk', [
                'ban' => ['label' => 'Yasakla', 'confirm' => true],
                'unban' => ['label' => 'Yasağı Kaldır', 'confirm' => false],
            ]);

        $html = $table->render();

        assert(str_contains($html, 'value=\'ban\''));
        assert(str_contains($html, 'data-confirm=\'true\''));
        assert(str_contains($html, 'value=\'unban\''));
        assert(str_contains($html, 'data-confirm=\'false\''));
    }

    public function testEnablePaginationSlicesRowsAndRendersPaginationControls(): void
    {
        $rows = [];
        for ($i = 1; $i <= 25; $i++) {
            $rows[] = ['id' => $i, 'name' => "Item #{$i}"];
        }

        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->addColumn('name', 'Name')
            ->setRows($rows)
            ->enablePagination(10, 1);

        $html = $table->render();

        assert(str_contains($html, 'Item #1'));
        assert(str_contains($html, 'Item #10'));
        assert(!str_contains($html, 'Item #11'));
        assert(str_contains($html, 'data-pagination-container'));
        assert(str_contains($html, 'data-page-btn=\'1\''));
        assert(str_contains($html, 'data-page-btn=\'2\''));
        assert(str_contains($html, 'data-page-btn=\'3\''));
    }

    public function testPaginationFooterContainsShowingEntriesText(): void
    {
        $rows = [
            ['id' => 1, 'name' => 'A'],
            ['id' => 2, 'name' => 'B'],
        ];

        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->setRows($rows)
            ->enablePagination(10, 1);

        $html = $table->render();

        assert(str_contains($html, 'data-pagination-from'));
        assert(str_contains($html, 'data-pagination-to'));
        assert(str_contains($html, 'data-pagination-total'));
        assert(str_contains($html, 'data-per-page-select'));
    }

    public function testPerPageSelectorOptionsRender(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->setRows([['id' => 1]])
            ->enablePagination(20, 1)
            ->setPerPageOptions([5, 10, 20, 30, 40, 50]);

        $html = $table->render();

        assert(str_contains($html, '<option value=\'5\'>5</option>'));
        assert(str_contains($html, '<option value=\'20\' selected>20</option>'));
        assert(str_contains($html, '<option value=\'50\'>50</option>'));
    }

    public function testUnallowedPerPageValueRejectsExploitAndDefaultsToTen(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->setRows([['id' => 1]])
            ->enablePagination(99999, 1);

        $html = $table->render();

        assert(str_contains($html, '<option value=\'10\' selected>10</option>'));
        assert(!str_contains($html, 'value=\'99999\''));
    }
}
