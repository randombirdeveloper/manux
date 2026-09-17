<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class RawSqlAllowlistTest extends TestCase
{
    public function testOnlyAllowlistedInfrastructureAdaptersExecuteRawSql(): void
    {
        \App\Core\FileLoader::requireOnce('bin.sql_audit');

        $rootDir = dirname(__DIR__, 2);
        $scanner = new \SqlAuditScanner($rootDir, [
            'format' => 'json',
            'output' => '/dev/null',
            'check' => true,
        ]);

        $exitCode = $scanner->run();
        $violations = $scanner->getViolations();

        $formattedViolations = [];
        foreach ($violations as $v) {
            $formattedViolations[] = sprintf(
                '%s:%d [%s] - %s',
                $v['file'],
                $v['line'],
                $v['operation'],
                $v['snippet']
            );
        }

        self::assertSame([], $formattedViolations, "Architecture violation: Application layer contains unauthorized raw SQL or direct PDO calls.");
        self::assertSame(0, $exitCode);
    }
}
