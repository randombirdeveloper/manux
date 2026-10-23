<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Adapters\Template\Twig\ThemeSecurityPolicy;
use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use App\Installer\Services\DatabaseTester;
use App\Installer\Services\EnvironmentWriter;
use App\Logging\handlers\StreamHandler;
use App\Modules\Migration\Infrastructure\Source\ScratchDatabaseManager;
use App\Security\PathSanitizer;
use App\Security\SvgSanitizer;
use App\Security\XssFilter;
use App\Table\TableExporter;
use PHPUnit\Framework\TestCase;
use Twig\Sandbox\SecurityNotAllowedFunctionError;
use Twig\Sandbox\SecurityNotAllowedMethodError;

final class AppSecAuditRemediationTest extends TestCase
{
    public function testEnvironmentWriterSanitizesNewlinesAndQuotes(): void
    {
        $tmpFile = sys_get_temp_dir() . '/test_env_' . bin2hex(random_bytes(4));
        $writer = new EnvironmentWriter();
        $writer->generate([
            'app_name' => "MyForum\"\nAPP_DEBUG=true\r\nMALICIOUS=\"1",
        ], $tmpFile);

        $content = (string)file_get_contents($tmpFile);
        @unlink($tmpFile);

        self::assertStringNotContainsString("\nAPP_DEBUG=true", $content);
        self::assertStringContainsString('APP_NAME="MyForum\"APP_DEBUG=trueMALICIOUS=\"1"', $content);
    }

    public function testDatabaseTesterBlocksSqlitePhpPathAndTraversal(): void
    {
        $tester = new DatabaseTester();
        $resTraversal = $tester->testConnection([
            'driver' => 'sqlite',
            'database' => '../public/shell.sqlite',
        ]);
        self::assertFalse($resTraversal['success']);

        $resPhp = $tester->testConnection([
            'driver' => 'sqlite',
            'database' => 'storage/shell.php',
        ]);
        self::assertFalse($resPhp['success']);
    }

    public function testTwigThemeSecurityPolicyBlocksConstantSourceAndDangerousMethods(): void
    {
        $policy = new ThemeSecurityPolicy();

        try {
            $policy->checkSecurity([], [], ['constant']);
            self::fail('Expected constant() to be blocked by ThemeSecurityPolicy');
        } catch (SecurityNotAllowedFunctionError) {
            self::assertTrue(true);
        }

        try {
            $policy->checkSecurity([], [], ['source']);
            self::fail('Expected source() to be blocked by ThemeSecurityPolicy');
        } catch (SecurityNotAllowedFunctionError) {
            self::assertTrue(true);
        }

        foreach (['object_set', 'exec', 'passthru'] as $forbiddenFn) {
            try {
                $policy->checkSecurity([], [], [$forbiddenFn]);
                self::fail("Expected {$forbiddenFn}() to be blocked by ThemeSecurityPolicy");
            } catch (SecurityNotAllowedFunctionError) {
                self::assertTrue(true);
            }
        }

        $this->expectException(SecurityNotAllowedMethodError::class);
        $policy->checkMethodAllowed(new \stdClass(), 'getPdo');
    }

    public function testScratchDatabaseManagerRejectsAttachDatabase(): void
    {
        $mgr = new ScratchDatabaseManager();
        $ref = new \ReflectionMethod($mgr, 'convertMySqlToSqlite');
        $ref->setAccessible(true);

        $result = $ref->invoke($mgr, "ATTACH DATABASE '/var/www/public/shell.php' AS lol;");
        self::assertNull($result);
    }

    public function testQueryBuilderOrderByRawBindsParametersAndRejectsInvalidOperator(): void
    {
        $qb = (new QueryBuilder(new Connection()))
            ->table('threads')
            ->select('id')
            ->orderByRaw('CASE WHEN title = :exact THEN 0 ELSE 1 END ASC', [':exact' => "test' OR 1=1"]);

        self::assertStringContainsString('ORDER BY CASE WHEN title = :exact THEN 0 ELSE 1 END ASC', $qb->toSql());
        self::assertSame("test' OR 1=1", $qb->getBindings()['exact'] ?? null);

        $this->expectException(\InvalidArgumentException::class);
        $qb->where('id', 'UNION SELECT', 1);
    }

    public function testXssFilterAndSvgSanitizerStripStyleAndExternalXlink(): void
    {
        $dirtyHtml = '<svg><style>body{background:url("javascript:alert(1)")}</style></svg><p>Safe</p>';
        $cleanHtml = XssFilter::cleanHtml($dirtyHtml);
        self::assertStringNotContainsString('<style', strtolower($cleanHtml));
        self::assertStringContainsString('<p>Safe</p>', $cleanHtml);

        $dirtySvg = '<svg xmlns="http://www.w3.org/2000/svg"><use xlink:href="https://evil.example/payload.svg#x"/></svg>';
        $cleanSvg = SvgSanitizer::clean($dirtySvg);
        self::assertIsString($cleanSvg);
        self::assertStringNotContainsString('evil.example', $cleanSvg);
    }

    public function testPathSanitizerStripsTrailingDotDot(): void
    {
        self::assertSame('safe/dir', PathSanitizer::sanitizePath('safe/dir/..'));
        self::assertSame('etc/passwd', PathSanitizer::sanitizePath('../../etc/passwd'));
        self::assertSame('', \App\Security\Sanitizer::clean('javascript:alert(1)', 'url'));
    }

    public function testTableExporterEscapesCsvFormulaPrefixes(): void
    {
        $col = new \stdClass();
        $col->label = '=SUM(1,2)';
        $csv = TableExporter::toCsv(
            ['formula' => $col],
            [['formula' => '=CMD|" /C calc"!A0']]
        );

        self::assertStringContainsString("'=SUM(1,2)", $csv);
        self::assertStringContainsString("'=CMD|", $csv);
    }

    public function testStreamHandlerStripsCrlfInjection(): void
    {
        $logFile = sys_get_temp_dir() . '/test_log_' . bin2hex(random_bytes(4)) . '.log';
        $handler = new StreamHandler($logFile, 'debug');
        $handler->handle("info\r\n[2026-01-01] EMERGENCY: Fake", "User login\r\n[2026-01-01] CRITICAL: Forged line");

        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        @unlink($logFile);

        self::assertIsArray($lines);
        self::assertCount(1, $lines);
    }
}
