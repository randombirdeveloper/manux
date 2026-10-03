<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use PHPUnit\Framework\TestCase;
use SqlAuditScanner;

final class SqlAuditScannerTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        \App\Core\FileLoader::requireOnce('bin.sql_audit');
        $this->tempDir = sys_get_temp_dir() . '/sql_audit_test_' . uniqid();
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
        parent::tearDown();
    }

    public function testMultilineSqlDetection(): void
    {
        $targetFile = $this->tempDir . '/multiline.php';
        $code = "<?php\n\$sql = \"SELECT id, name\nFROM custom_table\nWHERE id = 1\";\n";
        file_put_contents($targetFile, $code);

        $scanner = new SqlAuditScanner($this->tempDir, ['format' => 'json', 'output' => '/dev/null', 'check' => false]);
        $scanner->run();

        $results = $scanner->getResults();
        self::assertNotEmpty($results);

        $match = null;
        foreach ($results as $item) {
            if ($item['operation'] === 'SELECT') {
                $match = $item;
                break;
            }
        }

        self::assertNotNull($match);
        self::assertSame('SELECT', $match['operation']);
        self::assertStringContainsString('FROM custom_table', $match['snippet']);
    }

    public function testDynamicQueryCandidateDetection(): void
    {
        $targetFile = $this->tempDir . '/dynamic.php';
        $code = "<?php\n\$var = 'table';\n\$sql = 'SELECT * FROM ' . \$var . ' WHERE active = 1';\n";
        file_put_contents($targetFile, $code);

        $scanner = new SqlAuditScanner($this->tempDir, ['format' => 'json', 'output' => '/dev/null', 'check' => false]);
        $scanner->run();

        $results = $scanner->getResults();
        self::assertNotEmpty($results);

        $dynamicCandidate = null;
        foreach ($results as $item) {
            if (!empty($item['is_dynamic'])) {
                $dynamicCandidate = $item;
                break;
            }
        }

        self::assertNotNull($dynamicCandidate);
        self::assertTrue($dynamicCandidate['is_dynamic']);
    }

    public function testFalsePositiveFilteringForMethodsAndHtml(): void
    {
        $targetFile = $this->tempDir . '/false_positives.php';
        $code = "<?php\n\$form->select('category');\n\$user->delete();\n\$repo->create(['key' => 'val']);\n\$html = '<select name=\"role\"><option value=\"1\">Admin</option></select>';\n";
        file_put_contents($targetFile, $code);

        $scanner = new SqlAuditScanner($this->tempDir, ['format' => 'json', 'output' => '/dev/null', 'check' => true]);
        $exitCode = $scanner->run();

        $violations = $scanner->getViolations();
        self::assertSame([], $violations);
        self::assertSame(0, $exitCode);
    }

    public function testExcludedDirectoriesAndExtensions(): void
    {
        $vendorDir = $this->tempDir . '/vendor';
        mkdir($vendorDir, 0777, true);
        file_put_contents($vendorDir . '/evil.php', "<?php\n\$sql = 'SELECT * FROM secret_vendor';\n");

        $sqliteFile = $this->tempDir . '/sample.sqlite';
        file_put_contents($sqliteFile, 'CREATE TABLE test (id INT);');

        $scanner = new SqlAuditScanner($this->tempDir, ['format' => 'json', 'output' => '/dev/null', 'check' => true]);
        $scanner->run();

        $results = $scanner->getResults();
        self::assertCount(0, $results);
    }

    public function testCiViolationExitCodeWhenApplicationQueryFound(): void
    {
        $appDir = $this->tempDir . '/app/Controllers';
        mkdir($appDir, 0777, true);
        file_put_contents($appDir . '/BadController.php', "<?php\nclass BadController {\n    public function index(\$pdo) {\n        return \$pdo->query('SELECT * FROM illegal_app_table');\n    }\n}\n");

        $scanner = new SqlAuditScanner($this->tempDir, ['format' => 'json', 'output' => '/dev/null', 'check' => true]);
        $exitCode = $scanner->run();

        self::assertSame(1, $exitCode);
        $violations = $scanner->getViolations();
        self::assertCount(2, $violations);
        self::assertContains($violations[0]['category'], ['application_query', 'business_service_raw_sql']);
        self::assertContains($violations[1]['category'], ['application_query', 'business_service_raw_sql']);
    }

    public function testOutputFormatsAndFileOutput(): void
    {
        $appDir = $this->tempDir . '/app';
        mkdir($appDir, 0777, true);
        file_put_contents($appDir . '/Good.php', "<?php\nnamespace App;\nclass Good {}\n");

        $outputJsonFile = $this->tempDir . '/report.json';
        $jsonScanner = new SqlAuditScanner($this->tempDir, [
            'format' => 'json',
            'output' => $outputJsonFile,
            'check' => true,
        ]);
        $exitJson = $jsonScanner->run();

        self::assertSame(0, $exitJson);
        self::assertFileExists($outputJsonFile);
        $jsonDecoded = json_decode((string)file_get_contents($outputJsonFile), true);
        self::assertIsArray($jsonDecoded);
        self::assertArrayHasKey('results', $jsonDecoded);

        $outputMdFile = $this->tempDir . '/report.md';
        $mdScanner = new SqlAuditScanner($this->tempDir, [
            'format' => 'markdown',
            'output' => $outputMdFile,
            'check' => true,
        ]);
        $exitMd = $mdScanner->run();

        self::assertSame(0, $exitMd);
        self::assertFileExists($outputMdFile);
        $mdContent = (string)file_get_contents($outputMdFile);
        self::assertStringContainsString('# SQL Envanteri ve Mimari Denetim Raporu', $mdContent);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
