<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Modules\Migration\Application\Service\PluginMatcherService;
use App\Modules\Migration\Application\Service\PluginQuarantineService;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use Manux\Extension\MigrationMyBb\Rules\MyBbPluginRuleCatalog;
use PHPUnit\Framework\TestCase;

final class PluginMatcherAndQuarantineTest extends TestCase
{
    public function testPluginMatching(): void
    {
        $matcher = new PluginMatcherService();
        $catalog = MyBbPluginRuleCatalog::create();

        $discoveredTables = ['mybb_thx', 'mybb_alerts', 'custom_plugin_table'];
        $discoveredPlugins = [
            ['id' => 'thankyoulike', 'name' => 'Thank You / Like System'],
            ['id' => 'unknown_plugin_xyz'],
        ];

        $matches = $matcher->matchPlugins($discoveredPlugins, $discoveredTables, $catalog);
        $this->assertCount(2, $matches);

        $this->assertSame('thankyoulike', $matches[0]->sourcePluginId);
        $this->assertSame('reactions', $matches[0]->targetPluginId);
        $this->assertSame('exact', $matches[0]->matchType);
        $this->assertSame(95, $matches[0]->confidenceScore);

        $this->assertSame('unknown_plugin_xyz', $matches[1]->sourcePluginId);
        $this->assertNull($matches[1]->targetPluginId);
        $this->assertSame('unmatched', $matches[1]->matchType);
    }

    public function testPluginQuarantineSummary(): void
    {
        $tmpDir = sys_get_temp_dir();
        $quarantine = new PluginQuarantineService(null, $tmpDir);

        $sourceMock = $this->createMock(SourceConnectionInterface::class);
        $sourceMock->method('getTableColumns')->willReturn(['id', 'user_id', 'password_hash']);
        $sourceMock->method('getRowCount')->willReturn(42);
        $sourceMock->method('getSampleRows')->willReturn([
            ['id' => 1, 'user_id' => 10, 'password_hash' => 'plain_or_hash_secret'],
        ]);
        $sourceMock->method('getTablePrefix')->willReturn('mybb_');

        $summary = $quarantine->quarantineTables('run-test-quarantine', ['custom_plugin_table'], $sourceMock, 'mybb');

        $this->assertSame('run-test-quarantine', $summary->artifactId);
        $this->assertSame(1, $summary->totalTables);
        $this->assertSame(42, $summary->totalRows);
        $this->assertNotEmpty($summary->archivePath);
        $this->assertStringContainsString('CustomMybbPluginMigrationAdapter', $summary->scaffoldCode);

        $tableSchema = $summary->tableSummaries['custom_plugin_table'] ?? null;
        $this->assertNotNull($tableSchema);
        $this->assertSame('********', $tableSchema['samples'][0]['password_hash']);
    }
}
