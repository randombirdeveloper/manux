<?php

declare(strict_types=1);

namespace Tests\Integration\Framework;

use App\Adapters\AppExtensionStateStore;
use Framework\Adapter\State\DatabaseExtensionStateStore;
use Framework\Adapter\State\FileExtensionStateStore;
use Framework\Contracts\Extension\StateConflictException;
use PDO;
use PHPUnit\Framework\TestCase;

final class ExtensionStateCasTest extends TestCase
{
    private string $tempFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempFile = sys_get_temp_dir() . '/ext_state_test_' . bin2hex(random_bytes(6)) . '.json';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempFile)) {
            @unlink($this->tempFile);
        }
        parent::tearDown();
    }

    public function testFileStoreCasCommitSucceedsWhenRevisionMatches(): void
    {
        $store = new FileExtensionStateStore($this->tempFile, ['forum']);
        $initialRevision = $store->getRevision();

        $committed = $store->commit('default', $initialRevision, ['forum', 'moderation']);
        $this->assertTrue($committed);
        $this->assertSame($initialRevision + 1, $store->getRevision());
        $this->assertSame(['forum', 'moderation'], $store->getActiveExtensionIds());
    }

    public function testFileStoreCasThrowsOnRevisionMismatch(): void
    {
        $store = new FileExtensionStateStore($this->tempFile, ['forum']);
        $this->expectException(StateConflictException::class);
        $store->commit('default', 999, ['forum', 'moderation']);
    }

    public function testAppStoreCasCommitSucceeds(): void
    {
        $store = new AppExtensionStateStore(null, $this->tempFile, ['forum', 'messaging']);
        $initialRevision = $store->getRevision();

        $committed = $store->commit('default', $initialRevision, ['forum', 'messaging', 'discovery']);
        $this->assertTrue($committed);
        $this->assertSame($initialRevision + 1, $store->getRevision());
        $this->assertTrue($store->isExtensionActive('discovery'));
    }

    public function testAppStoreCasThrowsOnConflict(): void
    {
        $store = new AppExtensionStateStore(null, $this->tempFile, ['forum']);
        $this->expectException(StateConflictException::class);
        $store->commit('default', 999, ['forum', 'experience']);
    }

    public function testDatabaseStoreCasCommitSucceeds(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $store = new DatabaseExtensionStateStore($pdo);
        $store->activate('forum');

        $currentRev = $store->getRevision();
        $committed = $store->commit('default', $currentRev, ['forum', 'experience']);
        $this->assertTrue($committed);
        $this->assertTrue($store->isExtensionActive('experience'));
    }

    public function testDatabaseStoreCasThrowsOnConflict(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $store = new DatabaseExtensionStateStore($pdo);

        $this->expectException(StateConflictException::class);
        $store->commit('default', 999, ['forum', 'experience']);
    }
}
