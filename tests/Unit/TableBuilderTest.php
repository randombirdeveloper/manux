<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Table\TableBuilder;
use App\Table\TableColumn;
use App\Table\Contracts\TableDefinitionInterface;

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

        $this->assertTrue(str_contains($html, 'data-table-view=\'table\''), 'Table must contain table layout view');
        $this->assertTrue(str_contains($html, 'data-table-view=\'cards\''), 'Table must contain cards layout view');
        $this->assertTrue(str_contains($html, 'John'), 'Table must render row data');
        $this->assertTrue(str_contains($html, 'Stella'), 'Table must render second row data');
    }

    public function testTableBuilderEmptyState(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->setEmptyMessage('No data available');

        $html = $table->render();

        $this->assertTrue(str_contains($html, 'No data available'), 'Table must render empty state message when rows array is empty');
    }

    public function testTableBuilderToolbarWidgetsRendering(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->addColumn('title', 'Title')
            ->addRow(['id' => 1, 'title' => 'Test Item']);

        $html = $table->render();

        $this->assertTrue(str_contains($html, 'data-table-search'), 'TableBuilder must render live search filter widget input');
        $this->assertTrue(str_contains($html, 'data-table-sort-select'), 'TableBuilder must render sort select widget dropdown');
        $this->assertTrue(str_contains($html, "data-table-view-toggle='cards'"), 'TableBuilder must render card view toggle button');
        $this->assertTrue(str_contains($html, "data-table-view='cards'"), 'TableBuilder must render cards view container');
        $this->assertTrue(str_contains($html, "aria-sort='none'"), 'Sortable headers must expose their current sort state');
        $this->assertTrue(str_contains($html, "tabindex='0'"), 'Sortable headers must be keyboard focusable');
    }

    public function testTableDefinitionAndColumnObjectsDriveRendering(): void
    {
        $definition = new class implements TableDefinitionInterface {
            public function getColumns(): array
            {
                return [
                    new TableColumn('name', 'Name'),
                    new TableColumn('status', 'Status', static fn(mixed $value): string => '<strong>' . htmlspecialchars((string)$value) . '</strong>', 'center', false),
                ];
            }

            public function getRows(): array
            {
                return [['name' => '<Unsafe>', 'status' => 'Active']];
            }

            public function getEmptyMessage(): string
            {
                return 'Empty';
            }
        };

        $html = TableBuilder::create()->setDefinition($definition)->render();

        self::assertStringContainsString('&lt;Unsafe&gt;', $html);
        self::assertStringContainsString('<strong>Active</strong>', $html);
        self::assertStringContainsString('text-center', $html);
        self::assertStringNotContainsString("data-sort-key='status'", $html);
    }
}
