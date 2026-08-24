<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\Database\SchemaGenerator;

class DbSchemaSyncCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'db:schema-sync';
    }

    public function getDescription(): string
    {
        return __('cli.db_schema_sync_desc');
    }

    public function execute(array $args = []): int
    {
        return $this->handle($args);
    }

    public function handle(array $args = []): int
    {
        $connection = new Connection();
        $synced = SchemaGenerator::syncAll($connection);
        echo "[ OK ] " . __('cli.schema_synced_success', ['count' => (string)count($synced)]) . "\n";
        return 0;
    }
}
