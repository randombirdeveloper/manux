#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\CliBootstrap;
use App\Database\Connection;
use App\Database\EntityManager;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ManuxCommunitySeeder;
use Database\Seeders\CommunityTaxonomySeeder;
use Database\Seeders\ResearchBlogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;

$container = CliBootstrap::init();
$connection = $container->get(Connection::class);
$pdo = $connection->getPdo();
if (!$pdo instanceof \PDO) {
    throw new RuntimeException('A PDO database connection is required.');
}

$backupDir = dirname(__DIR__) . '/storage/backups';
if (!is_dir($backupDir) && !mkdir($backupDir, 0775, true) && !is_dir($backupDir)) {
    throw new RuntimeException('The backup directory could not be created.');
}

$snapshot = ['created_at' => date(DATE_ATOM), 'tables' => []];
$tableNames = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($tableNames as $tableName) {
    $safeName = str_replace('`', '``', (string)$tableName);
    $snapshot['tables'][(string)$tableName] = $pdo->query('SELECT * FROM `' . $safeName . '`')->fetchAll(\PDO::FETCH_ASSOC);
}
$backupPath = $backupDir . '/pre-manux-reset-' . date('Ymd-His') . '.json.gz';
$encoded = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
if (file_put_contents($backupPath, gzencode($encoded, 9)) === false) {
    throw new RuntimeException('The database backup could not be written.');
}

$em = new EntityManager($connection);
$roleSeeder = new RolePermissionSeeder();
$roles = $roleSeeder->seedRoles($em);
$admin = (new UserSeeder())->seedAdminUser($em, $roles);
$resetter = new ManuxCommunitySeeder();
$resetter->resetCommunity($em, (int)$admin->id);
(new DatabaseSeeder())->run($em);
(new ManuxCommunitySeeder())->run($em);
(new CommunityTaxonomySeeder())->run($em);
(new ResearchBlogSeeder())->run($em);

echo $backupPath . PHP_EOL;
