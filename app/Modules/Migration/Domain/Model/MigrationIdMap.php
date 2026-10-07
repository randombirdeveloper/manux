<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Model;

class MigrationIdMap
{
    public ?int $id = null;
    public string $run_uuid = '';
    public int $tenant_id = 1;
    public string $entity_type = '';
    public string $source_id = '';
    public string $target_id = '';
    public ?string $metadata = null;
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

    public function getParsedMetadata(): array
    {
        if (empty($this->metadata)) {
            return [];
        }
        $decoded = json_decode($this->metadata, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function setParsedMetadata(array $data): void
    {
        $this->metadata = (string)json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
