<?php

declare(strict_types=1);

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

foreach ($customArgs as $arg) {
    if (str_starts_with($arg, '--testsuite=')) {
        $selectedSuites[] = substr($arg, 12);
    } elseif (in_array($arg, $suites, true)) {
        $selectedSuites[] = $arg;
    } else {
        $passthruArgs[] = escapeshellarg($arg);
    }
}

if (empty($selectedSuites)) {
    $selectedSuites = $suites;
}

$startTime = microtime(true);
echo "Starting parallel test runner for suites: " . implode(', ', $selectedSuites) . PHP_EOL . PHP_EOL;

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$activeProcesses = [];
$results = [];

foreach ($selectedSuites as $suite) {
    $workerToken = strtolower($suite) . '_' . bin2hex(random_bytes(4));
    $env = array_merge($_ENV, getenv(), [
        'TEST_TOKEN' => $workerToken,
    ]);

    $cmdParts = [
        escapeshellarg($phpBinary),
        '-d',
        'zend.assertions=1',
        escapeshellarg($phpunitBinary),
        '--testsuite',
        escapeshellarg($suite),
        ...$passthruArgs,
    ];

    $cmd = implode(' ', $cmdParts);
    $proc = proc_open($cmd, $descriptors, $pipes, dirname(__DIR__), $env);

    if (is_resource($proc)) {
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $activeProcesses[$suite] = [
            'process' => $proc,
            'pipes' => $pipes,
            'output' => '',
            'error' => '',
            'start' => microtime(true),
        ];
        echo " [LAUNCHED] Testsuite: {$suite}" . PHP_EOL;
    } else {
        echo " [FAILED] Could not launch suite: {$suite}" . PHP_EOL;
        $results[$suite] = ['code' => 1, 'output' => '', 'time' => 0.0];
    }
}

$hasFailure = false;

while (!empty($activeProcesses)) {
    foreach ($activeProcesses as $suite => $info) {
        $out = stream_get_contents($info['pipes'][1]);
        if ($out !== false && $out !== '') {
            $activeProcesses[$suite]['output'] .= $out;
        }

        $err = stream_get_contents($info['pipes'][2]);
        if ($err !== false && $err !== '') {
            $activeProcesses[$suite]['error'] .= $err;
        }

        $status = proc_get_status($info['process']);
        if (!$status['running']) {
            $out = stream_get_contents($info['pipes'][1]);
            if ($out !== false && $out !== '') {
                $activeProcesses[$suite]['output'] .= $out;
            }
            $err = stream_get_contents($info['pipes'][2]);
            if ($err !== false && $err !== '') {
                $activeProcesses[$suite]['error'] .= $err;
            }

            fclose($info['pipes'][1]);
            fclose($info['pipes'][2]);
            $exitCode = proc_close($info['process']);

            $elapsed = round(microtime(true) - $info['start'], 2);
            $results[$suite] = [
                'code' => $exitCode,
                'output' => $activeProcesses[$suite]['output'],
                'error' => $activeProcesses[$suite]['error'],
                'time' => $elapsed,
            ];

            if ($exitCode === 0) {
                echo " [PASSED]   {$suite} in {$elapsed}s" . PHP_EOL;
            } else {
                echo " [FAILED]   {$suite} in {$elapsed}s (Exit code: {$exitCode})" . PHP_EOL;
                $hasFailure = true;
            }

            unset($activeProcesses[$suite]);
        }
    }

    usleep(20000);
}

$totalTime = round(microtime(true) - $startTime, 2);
echo PHP_EOL . "==========================================" . PHP_EOL;
echo "Parallel Test Run Summary ({$totalTime}s total):" . PHP_EOL;

foreach ($results as $suite => $res) {
    $statusText = $res['code'] === 0 ? 'OK' : 'FAIL';
    echo " - {$suite}: [{$statusText}] ({$res['time']}s)" . PHP_EOL;
    if ($res['code'] !== 0) {
        echo PHP_EOL . "--- Failure output for {$suite} ---" . PHP_EOL;
        echo $res['output'] . PHP_EOL;
        if (!empty($res['error'])) {
            echo $res['error'] . PHP_EOL;
        }
        echo "-----------------------------------" . PHP_EOL;
    }
}

exit($hasFailure ? 1 : 0);
