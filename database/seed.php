#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\CliBootstrap;
use App\Database\Connection;

$container = CliBootstrap::init();

$conn = $container->get(Connection::class);
$em = new \App\Database\EntityManager($conn);
$seeder = new \Database\Seeders\DatabaseSeeder();
$seeder->run($em);
