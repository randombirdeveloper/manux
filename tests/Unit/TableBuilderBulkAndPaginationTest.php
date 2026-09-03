<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Table\TableBuilder;
use App\Table\BulkAction\BulkActionRegistry;
use PHPUnit\Framework\TestCase;

class TableBuilderBulkAndPaginationTest extends TestCase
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

        $this->assertStringContainsString('data-bulk-master', $html);
        $this->assertStringContainsString('data-bulk-row', $html);
        $this->assertStringContainsString("value='1'", $html);
        $this->assertStringContainsString("value='2'", $html);
        $this->assertStringContainsString('data-bulk-bar', $html);
        $this->assertStringContainsString('table-bulk-bar', $html);
        $this->assertStringContainsString('data-bulk-apply', $html);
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
                'ban' => ['label' => 'Ban', 'confirm' => true],
                'unban' => ['label' => 'Unban', 'confirm' => false],
            ]);

        $html = $table->render();

        $this->assertStringContainsString("value='ban'", $html);
        $this->assertStringContainsString("data-confirm='true'", $html);
        $this->assertStringContainsString("value='unban'", $html);
        $this->assertStringContainsString("data-confirm='false'", $html);
    }

    public function testBulkActionRegistryDrivesBulkOptions(): void
    {
        $registry = new BulkActionRegistry();
        $registry->register('archive', 'Archive', 'fa-box-archive', 'purple', true);

        $html = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->setRows([['id' => 1]])
            ->enableBulkActions('/admin/items/bulk', $registry)
            ->render();

        self::assertStringContainsString("value='archive'", $html);
        self::assertStringContainsString("data-confirm='true'", $html);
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

        $this->assertStringContainsString('Item #1', $html);
        $this->assertStringContainsString('Item #10', $html);
        $this->assertStringNotContainsString('Item #11', $html);
        $this->assertStringContainsString('data-pagination-container', $html);
        $this->assertStringContainsString("data-page-btn='1'", $html);
        $this->assertStringContainsString("data-page-btn='2'", $html);
        $this->assertStringContainsString("data-page-btn='3'", $html);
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

        $this->assertStringContainsString('data-pagination-from', $html);
        $this->assertStringContainsString('data-pagination-to', $html);
        $this->assertStringContainsString('data-pagination-total', $html);
        $this->assertStringContainsString('data-per-page-select', $html);
    }

    public function testPerPageSelectorOptionsRender(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->setRows([['id' => 1]])
            ->enablePagination(20, 1)
            ->setPerPageOptions([5, 10, 20, 30, 40, 50]);

        $html = $table->render();

        $this->assertStringContainsString('data-custom-select', $html);
        $this->assertStringContainsString('data-select-value=\'[&quot;20&quot;]\'', $html);
        $this->assertStringContainsString('data-option-value=\'5\'', $html);
        $this->assertStringContainsString('data-option-value=\'50\'', $html);
    }

    public function testUnallowedPerPageValueRejectsExploitAndDefaultsToTen(): void
    {
        $table = TableBuilder::create()
            ->addColumn('id', 'ID')
            ->setRows([['id' => 1]])
            ->enablePagination(99999, 1);

        $html = $table->render();

        $this->assertStringContainsString('data-select-value=\'[&quot;10&quot;]\'', $html);
        $this->assertStringNotContainsString('data-select-value=\'[&quot;99999&quot;]\'', $html);
    }
}
