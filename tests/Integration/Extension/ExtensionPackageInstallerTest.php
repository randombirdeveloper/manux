<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use App\Exceptions\ValidationException;
use App\Services\Extension\ExtensionPackageInstaller;
use App\Services\Extension\ExtensionSecurityPolicy;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class ExtensionPackageInstallerTest extends TestCase
{
    private string $tempRoot;
    private string $pluginsDir;
    private string $stagingDir;
    private string $backupsDir;
    private string $configDir;
    private ExtensionPackageInstaller $installer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ext_inst_test_' . bin2hex(random_bytes(6));
        $this->pluginsDir = $this->tempRoot . '/plugins';
        $this->stagingDir = $this->tempRoot . '/staging';
        $this->backupsDir = $this->tempRoot . '/backups';
        $this->configDir = $this->tempRoot . '/config';

        @mkdir($this->pluginsDir, 0755, true);
        @mkdir($this->stagingDir, 0755, true);
        @mkdir($this->backupsDir, 0755, true);
        @mkdir($this->configDir, 0755, true);

        $this->installer = new ExtensionPackageInstaller(
            $this->pluginsDir,
            $this->stagingDir,
            $this->backupsDir,
            $this->configDir,
            securityPolicy: new ExtensionSecurityPolicy(true)
        );
    }

    protected function tearDown(): void
    {
        $this->recursiveDelete($this->tempRoot);
        parent::tearDown();
    }

    public function testRejectsZipWithDangerousExtensions(): void
    {
        $zipPath = $this->tempRoot . '/bad_package.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('extension.json', json_encode(['id' => 'bad_pkg']));
        $zip->addFromString('malicious.sh', 'rm -rf /');
        $zip->close();

        $validation = $this->installer->validateZipArchive($zipPath);
        self::assertFalse($validation['valid']);
    }

    public function testRejectsZipWithPathTraversal(): void
    {
        $zipPath = $this->tempRoot . '/traversal_package.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('extension.json', json_encode(['id' => 'traversal_pkg']));
        $zip->addFromString('../../../etc/passwd', 'root:x:0:0');
        $zip->close();

        $validation = $this->installer->validateZipArchive($zipPath);
        self::assertFalse($validation['valid']);
    }

    public function testRejectsZipWithSymbolicLinkEntry(): void
    {
        $zipPath = $this->tempRoot . '/symbolic_link_package.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('extension.json', (string)json_encode(['id' => 'symbolic_link_pkg']));
        $zip->addFromString('linked-file', 'target-file');
        $zip->setExternalAttributesName('linked-file', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $zip->close();

        $validation = $this->installer->validateZipArchive($zipPath);

        self::assertFalse($validation['valid']);
    }

    public function testInstallValidPackageSuccessfully(): void
    {
        $zipPath = $this->tempRoot . '/good_pkg.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $manifest = [
            'id' => 'sample_addon',
            'name' => 'Sample Addon',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'provider' => 'Sample\\Provider',
            'type' => 'plugin',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => [], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
            'contributions' => ['commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [], 'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => []],
            'capabilities' => [],
        ];
        $zip->addFromString('extension.json', (string)json_encode($manifest));
        $zip->addFromString('src/SampleProvider.php', '<?php declare(strict_types=1);');
        $zip->close();

        $result = $this->installer->installFromZip($zipPath);
        self::assertSame('sample_addon', $result['id']);
        self::assertDirectoryExists($this->pluginsDir . '/sample_addon');
        self::assertFileExists($this->pluginsDir . '/sample_addon/extension.json');
        self::assertFileExists($this->pluginsDir . '/sample_addon/src/SampleProvider.php');
    }

    public function testRejectsLegacyContractPackage(): void
    {
        $zipPath = $this->tempRoot . '/legacy_pkg.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('extension.json', (string)json_encode([
            'id' => 'legacy_addon',
            'name' => 'Legacy Addon',
            'version' => '1.0.0',
            'contractVersion' => '3.0',
        ]));
        $zip->close();

        $this->expectException(ValidationException::class);
        $this->installer->installFromZip($zipPath);
    }

    public function testEncryptedConfigSaveAndLoad(): void
    {
        $config = ['api_key' => 'secret_token_123', 'enabled' => true];
        $saved = $this->installer->saveEncryptedConfig('sample_addon', $config);
        self::assertTrue($saved);

        $loaded = $this->installer->loadEncryptedConfig('sample_addon');
        self::assertSame($config, $loaded);
    }

    public function testBackupAndRollback(): void
    {
        $addonDir = $this->pluginsDir . '/sample_addon';
        @mkdir($addonDir . '/src', 0755, true);
        file_put_contents($addonDir . '/extension.json', '{"id":"sample_addon","version":"1.0.0"}');
        file_put_contents($addonDir . '/src/FileV1.php', '<?php class V1 {}');

        $backupPath = $this->installer->backupExisting('sample_addon', $addonDir);
        self::assertNotNull($backupPath);
        self::assertFileExists($backupPath);

        file_put_contents($addonDir . '/src/FileV1.php', '<?php class BrokenV2 {}');

        $rollbackSuccess = $this->installer->rollback('sample_addon', $backupPath, $addonDir);
        self::assertTrue($rollbackSuccess);

        $content = (string)file_get_contents($addonDir . '/src/FileV1.php');
        self::assertSame('<?php class V1 {}', $content);
    }

    public function testRollbackRejectsInvalidBackupWithoutDeletingCurrentExtension(): void
    {
        $addonDir = $this->pluginsDir . '/sample_addon';
        @mkdir($addonDir, 0755, true);
        file_put_contents($addonDir . '/current.php', '<?php class CurrentVersion {}');

        $backupPath = $this->backupsDir . '/invalid_backup.zip';
        $zip = new ZipArchive();
        $zip->open($backupPath, ZipArchive::CREATE);
        $zip->addFromString('extension.json', '{"id":"sample_addon"}');
        $zip->addFromString('malicious.sh', 'exit 1');
        $zip->close();

        self::assertFalse($this->installer->rollback('sample_addon', $backupPath, $addonDir));
        self::assertFileExists($addonDir . '/current.php');
    }

    public function testUninstallRemovesFilesAndConfig(): void
    {
        $addonDir = $this->pluginsDir . '/sample_addon';
        @mkdir($addonDir, 0755, true);
        file_put_contents($addonDir . '/extension.json', '{"id":"sample_addon"}');
        $this->installer->saveEncryptedConfig('sample_addon', ['key' => 'val']);

        $uninstalled = $this->installer->uninstall('sample_addon', true);
        self::assertTrue($uninstalled);
        self::assertDirectoryDoesNotExist($addonDir);
        self::assertNull($this->installer->loadEncryptedConfig('sample_addon'));
    }

    private function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = glob($dir . '/*') ?: [];
        foreach ($files as $file) {
            if (is_dir($file)) {
                $this->recursiveDelete($file);
            } else {
                @unlink($file);
            }
        }
        @rmdir($dir);
    }
}
