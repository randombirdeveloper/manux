<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Contracts\SchemaDriftInspectorInterface;
use App\Console\CommandInterface;
use App\Core\Path;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;

final class DbSchemaSnapshotCommand implements CommandInterface
{
    public function __construct(
        private readonly EntityMetadataRegistry $registry,
        private readonly ?SchemaDriftInspectorInterface $inspector = null
    ) {
    }

    public function getName(): string
    {
        return 'db:schema-snapshot';
    }

    public function getDescription(): string
    {
        return __('cli.db_schema_snapshot_desc');
    }

    public function execute(array $args = []): int
    {
        return $this->handle($args);
    }

    public function buildSnapshotPayload(): array
    {
        $tables = [];
        foreach ($this->registry->all() as $entityClass => $metadata) {
            $tableName = $metadata->table;
            $columns = $metadata->columns;
            ksort($columns);
            $tables[$tableName] = [
                'entity' => $entityClass,
                'primary_key' => $metadata->primaryKey,
                'soft_delete' => $metadata->softDeleteColumn,
                'version' => $metadata->versionProperty,
                'columns' => $columns,
            ];
        }
        ksort($tables);

        $drift = $this->inspector !== null ? $this->inspector->inspect() : [];

        return [
            'table_count' => count($tables),
            'drift_count' => count($drift),
            'tables' => $tables,
            'drift' => $drift,
        ];
    }

    public function handle(array $args = []): int
    {
        $payload = $this->buildSnapshotPayload();
        $json = (string)json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;

        if (in_array('--stdout', $args, true)) {
            echo $json;
            return 0;
        }

        $outputPath = Path::storage('schema_snapshot.json');
        foreach ($args as $arg) {
            if (is_string($arg) && str_starts_with($arg, '--output=')) {
                $custom = trim(substr($arg, strlen('--output=')));
                if ($custom !== '') {
                    $outputPath = str_starts_with($custom, '/') ? $custom : Path::base($custom);
                }
            }
        }

        $dir = (string)pathinfo($outputPath, PATHINFO_DIRNAME);
        if ($dir !== '' && !is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($outputPath, $json);

        $status = __('cli.status_ok');
        $message = __('cli.db_schema_snapshot_written', [
            'tables' => (string)$payload['table_count'],
            'path' => $outputPath,
        ]);
        echo __('cli.command_result', ['status' => $status, 'message' => $message]) . PHP_EOL;

        return 0;
    }
}
