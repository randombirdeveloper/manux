<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

abstract class Migration
{
    abstract public function up(object $pdo): void;
    abstract public function down(object $pdo): void;
}

