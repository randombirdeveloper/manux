<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Model;

class MigrationRun
{
    public ?int $id = null;
    public string $run_uuid = '';
    public int $tenant_id = 1;
    public string $source_platform = '';
    public string $mode = 'one_off';
    public string $status = 'draft';
    public string $source_connection_type = 'direct_db';
    public ?string $source_config_encrypted = null;
    public ?string $target_options = null;
    public ?string $stats = null;
    public ?string $current_step = null;
    public int $pass_number = 1;
    public ?int $created_by = null;
    public ?string $started_at = null;
    public ?string $completed_at = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                $this->{$key} = $val;
            }
        }
        if (empty($this->run_uuid)) {
            $this->run_uuid = bin2hex(random_bytes(16));
        }
        if (empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }
        if (empty($this->updated_at)) {
            $this->updated_at = date('Y-m-d H:i:s');
        }
    }

    public function getParsedStats(): array
    {
        if (empty($this->stats)) {
            return [];
        }
        $decoded = json_decode($this->stats, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function setParsedStats(array $stats): void
    {
        $this->stats = (string)json_encode($stats, JSON_UNESCAPED_UNICODE);
    }

    public function getParsedTargetOptions(): array
    {
        if (empty($this->target_options)) {
            return [];
        }
        $decoded = json_decode($this->target_options, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function setParsedTargetOptions(array $options): void
    {
        $this->target_options = (string)json_encode($options, JSON_UNESCAPED_UNICODE);
    }

    public function isRunning(): bool
    {
        return in_array($this->status, ['running', 'analyzed', 'validating'], true);
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, ['completed', 'ready_for_cutover'], true);
    }

    public function isFailed(): bool
    {
        return in_array($this->status, ['failed', 'cancelled'], true);
    }
}
