<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Database\Connection;
use App\Database\SchemaGenerator;

class DbSchemaSyncCommand
{
    public function handle(array $args = []): int
    {
        $connection = new Connection();
        $synced = SchemaGenerator::syncAll($connection);
        echo "[ OK ] Successfully synchronized " . count($synced) . " ORM Entity tables.\n";
        return 0;
    }
}

