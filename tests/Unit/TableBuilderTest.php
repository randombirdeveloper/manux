<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Table\TableBuilder;

class TableBuilderTest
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

        assert(str_contains($html, 'hidden md:block'), 'Table must contain desktop responsive view');
        assert(str_contains($html, 'block md:hidden'), 'Table must contain mobile responsive card view');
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
}
