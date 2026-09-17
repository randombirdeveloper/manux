<?php

declare(strict_types=1);

$rawArgs = array_slice($argv, 1);
if (in_array('--parallel', $rawArgs, true) || in_array('-p', $rawArgs, true)) {
    $filteredArgs = array_values(array_filter($rawArgs, static fn (string $arg): bool => $arg !== '--parallel' && $arg !== '-p'));
    $argStrings = array_map(static fn (string $arg): string => escapeshellarg($arg), $filteredArgs);
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/parallel-runner.php') . ($argStrings ? ' ' . implode(' ', $argStrings) : '');
    passthru($cmd, $returnCode);
    exit($returnCode);
}

$phpUnitArguments = array_map(static fn (string $argument): string => escapeshellarg($argument), $rawArgs);
$configuredPhpBinary = $_ENV['FORUM_PHP_BINARY'] ?? getenv('FORUM_PHP_BINARY') ?: '';
$isWindows = PHP_OS_FAMILY === 'Windows';
$projectPhpBinary = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.tools' . DIRECTORY_SEPARATOR . 'php83' . DIRECTORY_SEPARATOR . 'php.exe';
$phpBinary = $configuredPhpBinary !== ''
    ? $configuredPhpBinary
    : ($isWindows && is_file($projectPhpBinary) ? $projectPhpBinary : PHP_BINARY);
$commandParts = [
    escapeshellarg($phpBinary),
    '-d',
    'zend.assertions=1',
    escapeshellarg(__DIR__ . '/../vendor/bin/phpunit'),
    ...$phpUnitArguments,
];

passthru(implode(' ', $commandParts), $returnCode);
exit($returnCode);
