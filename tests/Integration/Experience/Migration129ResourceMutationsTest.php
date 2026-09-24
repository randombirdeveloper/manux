<?php

declare(strict_types=1);

namespace Tests\Integration\Experience;

use App\Database\Connection;
use App\Database\MigrationRunner;
use PDO;
use PHPUnit\Framework\TestCase;

class Migration129ResourceMutationsTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
    }

    public function testResourceMutationsColumnsExistOnDraftsAndReleases(): void
    {
        $pdo = $this->connection->getPdo();

        $draftCols = $this->getColumnNames($pdo, 'forum_design_drafts');
        $this->assertContains('resource_mutations_json', $draftCols);

        $releaseCols = $this->getColumnNames($pdo, 'forum_design_releases');
        $this->assertContains('resource_mutations_json', $releaseCols);
        $this->assertContains('rollback_snapshot_json', $releaseCols);
    }

    public function testCategorySlugAliasesTableCreated(): void
    {
        $pdo = $this->connection->getPdo();

        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='category_slug_aliases'");
        $this->assertSame('category_slug_aliases', $stmt->fetchColumn());

        $cols = $this->getColumnNames($pdo, 'category_slug_aliases');
        $this->assertContains('id', $cols);
        $this->assertContains('category_id', $cols);
        $this->assertContains('slug', $cols);
        $this->assertContains('locale', $cols);
        $this->assertContains('created_at', $cols);

        $now = date('Y-m-d H:i:s');
        $ins = $pdo->prepare('INSERT INTO category_slug_aliases (category_id, slug, locale, created_at) VALUES (?, ?, ?, ?)');
        $ins->execute([10, 'eski-slug', 'tr', $now]);

        $this->expectException(\PDOException::class);
        $ins->execute([11, 'eski-slug', 'tr', $now]);
    }

    private function getColumnNames(PDO $pdo, string $table): array
    {
        $stmt = $pdo->query("PRAGMA table_info(\"{$table}\")");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_column($rows, 'name');
    }
}
