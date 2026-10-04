#!/usr/bin/env php
<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$reportsDir = $root . '/storage/reports';
if (!is_dir($reportsDir)) {
    @mkdir($reportsDir, 0755, true);
}

$startTime = microtime(true);

fwrite(STDOUT, "Starting quality report generation...\n");

$results = [
    'timestamp' => date('c'),
    'environment' => [
        'php_version' => PHP_VERSION,
        'os' => PHP_OS,
    ],
    'checks' => [],
    'summary' => [
        'total_checks' => 0,
        'passed_checks' => 0,
        'failed_checks' => 0,
        'status' => 'passed',
        'duration_seconds' => 0.0,
    ],
];

$commands = [
    'migration_audit' => [
        'cmd' => 'php bin/audit-migration-prefixes.php',
        'label' => 'Migration Prefix Audit',
    ],
    'sql_audit' => [
        'cmd' => 'php bin/sql-audit.php --check',
        'label' => 'SQL Security Audit',
    ],
    'strip_comments' => [
        'cmd' => 'php bin/strip-comments.php --check',
        'label' => 'No Comments Check',
    ],
    'unlocalized_text' => [
        'cmd' => 'php bin/audit-unlocalized-text.php --strict',
        'label' => 'Localization Audit',
    ],
    'phpstan' => [
        'cmd' => 'vendor/bin/phpstan analyse --memory-limit=1G --no-progress --error-format=json',
        'label' => 'PHPStan Level 8 Analysis',
        'parse_json' => true,
    ],
];

foreach ($commands as $key => $config) {
    $results['summary']['total_checks']++;
    $cmd = $config['cmd'];
    $output = [];
    $exitCode = 0;
    exec($cmd . ' 2>&1', $output, $exitCode);

    $rawOutput = implode("\n", $output);
    $passed = ($exitCode === 0);

    if ($passed) {
        $results['summary']['passed_checks']++;
    } else {
        $results['summary']['failed_checks']++;
        $results['summary']['status'] = 'failed';
    }

    $entry = [
        'label' => $config['label'],
        'passed' => $passed,
        'exit_code' => $exitCode,
    ];

    if (!empty($config['parse_json'])) {
        $parsed = json_decode($rawOutput, true);
        if (is_array($parsed)) {
            $entry['total_errors'] = $parsed['totals']['file_errors'] ?? ($parsed['totals']['errors'] ?? 0);
        }
    }

    $results['checks'][$key] = $entry;
    $statusText = $passed ? '[PASS]' : '[FAIL]';
    fwrite(STDOUT, "  {$statusText} {$config['label']}\n");
}

$results['summary']['duration_seconds'] = round(microtime(true) - $startTime, 2);

$reportPath = $reportsDir . '/quality-report.json';
file_put_contents($reportPath, (string)json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

fwrite(STDOUT, "Quality report written to {$reportPath}\n");
exit($results['summary']['failed_checks'] === 0 ? 0 : 1);
