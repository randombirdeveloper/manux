#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$envPath = __DIR__ . '/../.env';
if (file_exists($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (str_contains($line, '=')) {
            [$key, $val] = explode('=', $line, 2);
            $val = trim($val, "\"' ");
            $_ENV[trim($key)] = $val;
            putenv(trim($key) . '=' . $val);
        }
    }
}

$database = require __DIR__ . '/../config/database.php';
$driver = (string)$database['default'];
$dbConfig = (array)($database['connections'][$driver] ?? []);
$conn = new \App\Database\Connection($dbConfig);

$em = new \App\Database\EntityManager($conn);
require_once __DIR__ . '/seeders/DatabaseSeeder.php';
$seeder = new \Database\Seeders\DatabaseSeeder();
$seeder->run($em);
