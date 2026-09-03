<?php

declare(strict_types=1);

$phpUnitArguments = array_map(static fn (string $argument): string => escapeshellarg($argument), array_slice($argv, 1));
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
