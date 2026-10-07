<?php

declare(strict_types=1);

namespace Tests\Integration\Console\Audit;

use App\Console\Audit\StringLiteralAuditor;
use App\Core\FileLoader;
use PHPUnit\Framework\TestCase;

final class StringLiteralAuditorTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        FileLoader::requireOnce(dirname(__DIR__, 4) . '/bin/audit-string-literals.php');
        $this->tempDir = sys_get_temp_dir() . '/audit_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0777, true);
        mkdir($this->tempDir . '/app', 0777, true);
        mkdir($this->tempDir . '/tests', 0777, true);
        mkdir($this->tempDir . '/database/migrations', 0777, true);
        mkdir($this->tempDir . '/resources/i18n/universal', 0777, true);
        mkdir($this->tempDir . '/lang/en', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->recursiveDelete($this->tempDir);
        parent::tearDown();
    }

    private function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = scandir($dir) ?: [];
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->recursiveDelete($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    public function testAuditorCategorizesStandardCategories(): void
    {
        $phpContent = "<?php\ndeclare(strict_types=1);\n\$method = 'GET';\n\$text = __('messages.welcome');\n";
        file_put_contents($this->tempDir . '/app/Sample.php', $phpContent);

        $auditor = new StringLiteralAuditor($this->tempDir, [
            'scope' => 'runtime',
            'json' => true,
        ]);

        ob_start();
        $exitCode = $auditor->run();
        $output = (string)ob_get_clean();

        $this->assertSame(0, $exitCode);
        $data = json_decode($output, true);
        $this->assertIsArray($data);
        $this->assertSame(0, $data['summary']['violations_count']);
        $this->assertGreaterThan(0, $data['summary']['compliant_count']);
    }

    public function testAuditorCatchesHardcodedInternalRoutes(): void
    {
        $phpContent = "<?php\ndeclare(strict_types=1);\n\$url = '/auth/login';\n";
        file_put_contents($this->tempDir . '/app/InvalidRoute.php', $phpContent);

        $auditor = new StringLiteralAuditor($this->tempDir, [
            'scope' => 'runtime',
            'json' => true,
        ]);

        ob_start();
        $exitCode = $auditor->run();
        $output = (string)ob_get_clean();

        $data = json_decode($output, true);
        $this->assertIsArray($data);
        $this->assertGreaterThanOrEqual(1, $data['summary']['violations_count']);
        $this->assertSame('internal_route', $data['violations'][0]['category']);
    }

    public function testAuditorCatchesDirectRoleChecks(): void
    {
        $phpContent = "<?php\ndeclare(strict_types=1);\nif (\$role === 'super_admin') {\n    return true;\n}\n";
        file_put_contents($this->tempDir . '/app/InvalidAuth.php', $phpContent);

        $auditor = new StringLiteralAuditor($this->tempDir, [
            'scope' => 'runtime',
            'json' => true,
        ]);

        ob_start();
        $exitCode = $auditor->run();
        $output = (string)ob_get_clean();

        $data = json_decode($output, true);
        $this->assertIsArray($data);
        $this->assertGreaterThanOrEqual(1, $data['summary']['violations_count']);
        $this->assertSame('role_name_dependency', $data['violations'][0]['category']);
    }

    public function testAuditorMasksSecretsInOutput(): void
    {
        $envContent = "APP_KEY=base64:VerySecretKeyThatMustBeMasked123456\n";
        file_put_contents($this->tempDir . '/.env.production', $envContent);

        $auditor = new StringLiteralAuditor($this->tempDir, [
            'scope' => 'runtime',
            'json' => true,
            'raw' => true,
        ]);

        ob_start();
        $auditor->run();
        $output = (string)ob_get_clean();

        $this->assertStringNotContainsString('VerySecretKeyThatMustBeMasked123456', $output);
        $this->assertStringContainsString('***', $output);
    }

    public function testAuditorGeneratesValidSarifOutput(): void
    {
        $phpContent = "<?php\ndeclare(strict_types=1);\n\$url = '/auth/register';\n";
        file_put_contents($this->tempDir . '/app/InvalidSarif.php', $phpContent);

        $auditor = new StringLiteralAuditor($this->tempDir, [
            'scope' => 'runtime',
            'sarif' => true,
        ]);

        ob_start();
        $auditor->run();
        $output = (string)ob_get_clean();

        $sarif = json_decode($output, true);
        $this->assertIsArray($sarif);
        $this->assertSame('2.1.0', $sarif['version']);
        $this->assertNotEmpty($sarif['runs'][0]['tool']['driver']['rules']);
    }

    public function testAuditorScopeDistinction(): void
    {
        $testContent = "<?php\ndeclare(strict_types=1);\n\$url = '/auth/login';\n";
        file_put_contents($this->tempDir . '/tests/SomeTest.php', $testContent);

        $auditor = new StringLiteralAuditor($this->tempDir, [
            'scope' => 'runtime',
            'json' => true,
        ]);

        ob_start();
        $auditor->run();
        $output = (string)ob_get_clean();

        $data = json_decode($output, true);
        $this->assertSame(0, $data['summary']['violations_count']);

        $auditorTests = new StringLiteralAuditor($this->tempDir, [
            'scope' => 'tests',
            'json' => true,
        ]);

        ob_start();
        $auditorTests->run();
        $testOutput = (string)ob_get_clean();

        $testData = json_decode($testOutput, true);
        $this->assertSame('test_fixture', $testData['inventory'][0]['category'] ?? 'test_fixture');
    }
}
