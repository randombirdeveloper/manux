<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use App\Infrastructure\Persistence\DatabaseExtensionOperationRepository;
use App\Services\Extension\ExtensionCompatibilityResolver;
use App\Services\Extension\ExtensionBackupManager;
use App\Services\Extension\ExtensionTrustStore;
use App\Services\Extension\ExtensionUpdateOrchestrator;
use PDO;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class ExtensionUpdateOrchestratorRollbackTest extends TestCase
{
    private string $tempDir;
    private string $pluginsDir;
    private string $stagingDir;
    private string $backupsDir;
    private PDO $pdo;
    private ExtensionUpdateOrchestrator $orchestrator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . '/manux_orch_test_' . bin2hex(random_bytes(6));
        $this->pluginsDir = $this->tempDir . '/plugins';
        $this->stagingDir = $this->tempDir . '/staging';
        $this->backupsDir = $this->tempDir . '/backups';

        mkdir($this->pluginsDir, 0755, true);
        mkdir($this->stagingDir, 0755, true);
        mkdir($this->backupsDir, 0755, true);

        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS extension_installations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                extension_id VARCHAR(64) NOT NULL UNIQUE,
                installed_version VARCHAR(32) NOT NULL,
                source VARCHAR(32) NOT NULL DEFAULT 'local',
                payload_digest VARCHAR(64) NULL,
                key_id VARCHAR(64) NULL,
                trust_verdict VARCHAR(32) NOT NULL DEFAULT 'unsigned',
                installed_at VARCHAR(64) NOT NULL,
                updated_at VARCHAR(64) NOT NULL
            );

            CREATE TABLE IF NOT EXISTS extension_operations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                operation_uuid VARCHAR(64) NOT NULL UNIQUE,
                extension_id VARCHAR(64) NOT NULL,
                operation_type VARCHAR(32) NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'pending',
                from_version VARCHAR(32) NULL,
                to_version VARCHAR(32) NULL,
                actor_id INTEGER NULL,
                idempotency_key VARCHAR(64) NULL,
                plan_summary TEXT NULL,
                error_key VARCHAR(128) NULL,
                created_at VARCHAR(64) NOT NULL,
                completed_at VARCHAR(64) NULL
            );

            CREATE TABLE IF NOT EXISTS extension_operation_steps (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                operation_id INTEGER NOT NULL,
                step_name VARCHAR(64) NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'pending',
                duration_ms INTEGER NOT NULL DEFAULT 0,
                error_message TEXT NULL,
                step_output TEXT NULL,
                created_at VARCHAR(64) NOT NULL
            );

            CREATE TABLE IF NOT EXISTS extension_trust_decisions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                extension_id VARCHAR(64) NOT NULL,
                package_digest VARCHAR(64) NOT NULL,
                decision VARCHAR(32) NOT NULL,
                user_id INTEGER NOT NULL,
                justification TEXT NOT NULL,
                created_at VARCHAR(64) NOT NULL
            );
        ");

        $repo = new DatabaseExtensionOperationRepository($this->pdo);
        $resolver = new ExtensionCompatibilityResolver();
        $trust = new ExtensionTrustStore($this->pdo);

        $this->orchestrator = new ExtensionUpdateOrchestrator(
            $repo,
            $resolver,
            $trust,
            null,
            $this->pluginsDir,
            $this->stagingDir,
            $this->backupsDir
        );
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                $todo($fileinfo->getRealPath());
            }
            rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    public function testSuccessfulInstallAndSubsequentUpdate(): void
    {
        $v1Zip = $this->tempDir . '/test_plugin-1.0.0.zip';
        $this->createPackageZip($v1Zip, 'test_plugin', '1.0.0', 'Original Content v1');

        $plan1 = $this->orchestrator->generatePlan('test_plugin', '1.0.0', $v1Zip);
        $result1 = $this->orchestrator->executePlan($plan1);

        self::assertTrue($result1->success);
        self::assertSame('committed', $result1->status);
        self::assertFileExists($this->pluginsDir . '/test_plugin/content.txt');
        self::assertSame('Original Content v1', file_get_contents($this->pluginsDir . '/test_plugin/content.txt'));

        $v2Zip = $this->tempDir . '/test_plugin-2.0.0.zip';
        $this->createPackageZip($v2Zip, 'test_plugin', '2.0.0', 'Updated Content v2');

        $plan2 = $this->orchestrator->generatePlan('test_plugin', '2.0.0', $v2Zip);
        $result2 = $this->orchestrator->executePlan($plan2);

        self::assertTrue($result2->success);
        self::assertSame('committed', $result2->status);
        self::assertFileExists($this->pluginsDir . '/test_plugin/content.txt');
        self::assertSame('Updated Content v2', file_get_contents($this->pluginsDir . '/test_plugin/content.txt'));
        self::assertNotNull($result2->backupPath);
        self::assertFileExists($result2->backupPath);
    }

    public function testFailureInjectionTriggersAutomatedRollback(): void
    {
        $v1Zip = $this->tempDir . '/rollback_plugin-1.0.0.zip';
        $this->createPackageZip($v1Zip, 'rollback_plugin', '1.0.0', 'Stable v1');

        $plan1 = $this->orchestrator->generatePlan('rollback_plugin', '1.0.0', $v1Zip);
        $result1 = $this->orchestrator->executePlan($plan1);
        self::assertTrue($result1->success);

        $brokenZip = $this->tempDir . '/broken.zip';
        file_put_contents($brokenZip, 'corrupted non-zip data');

        $plan2 = $this->orchestrator->generatePlan('rollback_plugin', '2.0.0', $brokenZip);
        $result2 = $this->orchestrator->executePlan($plan2);

        self::assertFalse($result2->success);
        self::assertSame('rolled_back', $result2->status);

        self::assertFileExists($this->pluginsDir . '/rollback_plugin/content.txt');
        self::assertSame('Stable v1', file_get_contents($this->pluginsDir . '/rollback_plugin/content.txt'));
    }

    public function testDangerousPackageTriggersAutomatedRollback(): void
    {
        $v1Zip = $this->tempDir . '/security_plugin-1.0.0.zip';
        $this->createPackageZip($v1Zip, 'security_plugin', '1.0.0', 'Stable v1');
        self::assertTrue($this->orchestrator->executePlan($this->orchestrator->generatePlan('security_plugin', '1.0.0', $v1Zip))->success);

        $dangerousZip = $this->tempDir . '/dangerous.zip';
        $zip = new ZipArchive();
        $zip->open($dangerousZip, ZipArchive::CREATE);
        $zip->addFromString('extension.json', (string)json_encode($this->manifest('security_plugin', '2.0.0')));
        $zip->addFromString('bin/payload.sh', 'exit 1');
        $zip->close();

        $result = $this->orchestrator->executePlan($this->orchestrator->generatePlan('security_plugin', '2.0.0', $dangerousZip));

        self::assertFalse($result->success);
        self::assertSame('rolled_back', $result->status);
        self::assertSame('Stable v1', file_get_contents($this->pluginsDir . '/security_plugin/content.txt'));
    }

    public function testInvalidBackupDoesNotReplaceCurrentExtension(): void
    {
        $targetDir = $this->pluginsDir . '/backup-security';
        mkdir($targetDir, 0755, true);
        file_put_contents($targetDir . '/current.txt', 'Current content');

        $backupPath = $this->backupsDir . '/invalid-backup.zip';
        $zip = new ZipArchive();
        $zip->open($backupPath, ZipArchive::CREATE);
        $zip->addFromString('extension.json', '{"id":"backup-security"}');
        $zip->addFromString('payload.sh', 'exit 1');
        $zip->close();

        (new ExtensionBackupManager($this->backupsDir))->restoreBackup($backupPath, $targetDir);

        self::assertFileExists($targetDir . '/current.txt');
        self::assertSame('Current content', file_get_contents($targetDir . '/current.txt'));
    }

    private function createPackageZip(string $path, string $id, string $version, string $content): void
    {
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $manifest = $this->manifest($id, $version);
        $zip->addFromString('extension.json', json_encode($manifest));
        $zip->addFromString('content.txt', $content);
        $zip->close();
    }

    private function manifest(string $id, string $version): array
    {
        return [
            'id' => $id,
            'name' => ucfirst($id),
            'type' => 'plugin',
            'version' => $version,
            'contractVersion' => '4.0',
            'provider' => '',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => [], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
            'contributions' => [
                'commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [],
                'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => [],
            ],
            'capabilities' => ['routes'],
        ];
    }
}
