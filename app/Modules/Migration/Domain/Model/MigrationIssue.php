<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Model;

class MigrationIssue
{
    public ?int $id = null;
    public string $run_uuid = '';
    public string $step_key = '';
    public string $severity = 'warning';
    public ?string $entity_type = null;
    public ?string $source_id = null;
    public string $issue_code = '';
    public string $message = '';
    public ?string $raw_payload = null;
    public bool $acknowledged = false;
    public string $created_at = '';

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                $this->{$key} = $val;
            }
        }
        if (empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }
    }

    public function isCritical(): bool
    {
        return $this->severity === 'critical';
    }
}
