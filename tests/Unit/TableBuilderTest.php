<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Table\TableBuilder;

class TableBuilderTest extends TestCase
{
    public function testTableBuilderRenderingAndResponsiveViews(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->addColumn('name', 'User Name')
            ->addColumn('status', 'Status', function ($val) {
                return "<span class='badge'>{$val}</span>";
            })
            ->addRow(['id' => 1, 'name' => 'John', 'status' => 'Active'])
            ->addRow(['id' => 2, 'name' => 'Stella', 'status' => 'Pending']);

        $html = $table->render();

        assert(str_contains($html, 'data-table-view=\'table\''), 'Table must contain table layout view');
        assert(str_contains($html, 'data-table-view=\'cards\''), 'Table must contain cards layout view');
        assert(str_contains($html, 'John'), 'Table must render row data');
        assert(str_contains($html, 'Stella'), 'Table must render second row data');
    }

    public function testTableBuilderEmptyState(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->setEmptyMessage('No data available');

        $html = $table->render();

        assert(str_contains($html, 'No data available'), 'Table must render empty state message when rows array is empty');
    }

    public function testTableBuilderToolbarWidgetsRendering(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->addColumn('title', 'Title')
            ->addRow(['id' => 1, 'title' => 'Test Item']);

        $html = $table->render();

        assert(str_contains($html, 'data-table-search'), 'TableBuilder must render live search filter widget input');
        assert(str_contains($html, 'data-table-sort-select'), 'TableBuilder must render sort select widget dropdown');
        assert(str_contains($html, "data-table-view-toggle='cards'"), 'TableBuilder must render card view toggle button');
        assert(str_contains($html, "data-table-view='cards'"), 'TableBuilder must render cards view container');
    }
}
