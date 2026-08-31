<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Contracts\SchemaDriftInspectorInterface;
use App\Console\CommandInterface;

final class DbSchemaInspectCommand implements CommandInterface
{
    public function __construct(private readonly SchemaDriftInspectorInterface $inspector)
    {
    }

    public function getName(): string
    {
        return 'db:schema-inspect';
    }

    public function getDescription(): string
    {
        return __('cli.db_schema_inspect_desc');
    }

    public function execute(array $args = []): int
    {
        return $this->handle($args);
    }

    public function handle(array $args = []): int
    {
        $drift = $this->inspector->inspect();
        $successful = $drift === [];
        $status = $successful ? __('cli.status_ok') : __('cli.status_error');
        $message = $successful ? __('cli.schema_drift_free') : __('cli.schema_drift_found', ['count' => (string)count($drift)]);
        echo __('cli.command_result', ['status' => $status, 'message' => $message]) . PHP_EOL;
        return $successful ? 0 : 1;
    }
}
