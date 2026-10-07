<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

$configuredPhpBinary = $_ENV['FORUM_PHP_BINARY'] ?? getenv('FORUM_PHP_BINARY') ?: '';
$isWindows = PHP_OS_FAMILY === 'Windows';
$projectPhpBinary = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.tools' . DIRECTORY_SEPARATOR . 'php83' . DIRECTORY_SEPARATOR . 'php.exe';
$phpBinary = $configuredPhpBinary !== ''
    ? $configuredPhpBinary
    : ($isWindows && is_file($projectPhpBinary) ? $projectPhpBinary : PHP_BINARY);

$phpunitBinary = dirname(__DIR__) . '/vendor/bin/phpunit';

$customArgs = array_slice($argv, 1);
$suites = ['Architecture', 'Unit', 'Feature', 'Integration', 'Performance'];

$selectedSuites = [];
$passthruArgs = [];
$shardArg = null;

foreach ($customArgs as $arg) {
    if (str_starts_with($arg, '--testsuite=')) {
        $selectedSuites[] = substr($arg, 12);
    } elseif (str_starts_with($arg, '--shard=')) {
        $shardArg = substr($arg, 8);
    } elseif (in_array($arg, $suites, true)) {
        $selectedSuites[] = $arg;
    } else {
        $passthruArgs[] = escapeshellarg($arg);
    }
}

if (empty($selectedSuites)) {
    $selectedSuites = $suites;
}

$tasks = [];

foreach ($selectedSuites as $suite) {
    if ($suite === 'Integration') {
        if ($shardArg !== null) {
            $parts = explode('/', $shardArg);
            $shardIdx = (int)($parts[0] ?? 1);
            $totalShards = (int)($parts[1] ?? 4);
            $shardFiles = \Tests\Support\IntegrationTestSharder::getShardFiles($shardIdx, $totalShards);
            $tasks["Integration_Shard{$shardIdx}"] = [
                'type' => 'files',
                'files' => $shardFiles,
            ];
        } else {
            for ($i = 1; $i <= 4; $i++) {
                $shardFiles = \Tests\Support\IntegrationTestSharder::getShardFiles($i, 4);
                $tasks["Integration_Shard{$i}"] = [
                    'type' => 'files',
                    'files' => $shardFiles,
                ];
            }
        }
    } else {
        $tasks[$suite] = [
            'type' => 'suite',
            'suite' => $suite,
        ];
    }
}

$startTime = microtime(true);
echo "Starting parallel test runner for tasks: " . implode(', ', array_keys($tasks)) . PHP_EOL . PHP_EOL;

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$activeProcesses = [];
$results = [];

foreach ($tasks as $taskName => $taskConfig) {
    $workerToken = strtolower($taskName) . '_' . bin2hex(random_bytes(4));
    $env = array_merge($_ENV, getenv(), [
        'TEST_TOKEN' => $workerToken,
    ]);

    if ($taskConfig['type'] === 'suite') {
        $cmdParts = [
            escapeshellarg($phpBinary),
            escapeshellarg($phpunitBinary),
            '--testsuite',
            escapeshellarg($taskConfig['suite']),
            ...$passthruArgs,
        ];
    } else {
        $fileArgs = array_map(static fn (string $file): string => escapeshellarg($file), $taskConfig['files']);
        $cmdParts = [
            escapeshellarg($phpBinary),
            escapeshellarg($phpunitBinary),
            ...$fileArgs,
            ...$passthruArgs,
        ];
    }

    $cmd = implode(' ', $cmdParts);
    $proc = proc_open($cmd, $descriptors, $pipes, dirname(__DIR__), $env);

    if (is_resource($proc)) {
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $activeProcesses[$taskName] = [
            'process' => $proc,
            'pipes' => $pipes,
            'output' => '',
            'error' => '',
            'start' => microtime(true),
            'dbName' => 'manux_test_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $workerToken),
        ];
        echo " [LAUNCHED] {$taskName}" . PHP_EOL;
    } else {
        echo " [FAILED] Could not launch: {$taskName}" . PHP_EOL;
        $results[$taskName] = ['code' => 1, 'output' => '', 'time' => 0.0];
    }
}

$hasFailure = false;

while (!empty($activeProcesses)) {
    foreach ($activeProcesses as $taskName => $info) {
        $out = stream_get_contents($info['pipes'][1]);
        if ($out !== false && $out !== '') {
            $activeProcesses[$taskName]['output'] .= $out;
        }

        $err = stream_get_contents($info['pipes'][2]);
        if ($err !== false && $err !== '') {
            $activeProcesses[$taskName]['error'] .= $err;
        }

        $status = proc_get_status($info['process']);
        if (!$status['running']) {
            $out = stream_get_contents($info['pipes'][1]);
            if ($out !== false && $out !== '') {
                $activeProcesses[$taskName]['output'] .= $out;
            }
            $err = stream_get_contents($info['pipes'][2]);
            if ($err !== false && $err !== '') {
                $activeProcesses[$taskName]['error'] .= $err;
            }

            fclose($info['pipes'][1]);
            fclose($info['pipes'][2]);
            $exitCode = proc_close($info['process']);

            if (!empty($info['dbName'])) {
                try {
                    $dbHost = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
                    $dbPort = (int)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: 3306);
                    $dbUser = $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'forum_user';
                    $dbPass = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: 'forum_secret';
                    $cleanupPdo = new \PDO("mysql:host={$dbHost};port={$dbPort};charset=utf8mb4", $dbUser, $dbPass, [
                        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_SILENT,
                    ]);
                    $cleanupPdo->exec("DROP DATABASE IF EXISTS `{$info['dbName']}`");
                } catch (\Throwable) {
                }
            }

            $elapsed = round(microtime(true) - $info['start'], 2);
            $results[$taskName] = [
                'code' => $exitCode,
                'output' => $activeProcesses[$taskName]['output'],
                'error' => $activeProcesses[$taskName]['error'],
                'time' => $elapsed,
            ];

            if ($exitCode === 0) {
                echo " [PASSED]   {$taskName} in {$elapsed}s" . PHP_EOL;
            } else {
                echo " [FAILED]   {$taskName} in {$elapsed}s (Exit code: {$exitCode})" . PHP_EOL;
                $hasFailure = true;
            }

            unset($activeProcesses[$taskName]);
        }
    }

    usleep(20000);
}

$totalTime = round(microtime(true) - $startTime, 2);
echo PHP_EOL . "==========================================" . PHP_EOL;
echo "Parallel Test Run Summary ({$totalTime}s total):" . PHP_EOL;

foreach ($results as $taskName => $res) {
    $statusText = $res['code'] === 0 ? 'OK' : 'FAIL';
    echo " - {$taskName}: [{$statusText}] ({$res['time']}s)" . PHP_EOL;
    if ($res['code'] !== 0) {
        echo PHP_EOL . "--- Failure output for {$taskName} ---" . PHP_EOL;
        echo $res['output'] . PHP_EOL;
        if (!empty($res['error'])) {
            echo $res['error'] . PHP_EOL;
        }
        echo "-----------------------------------" . PHP_EOL;
    }
}

exit($hasFailure ? 1 : 0);
