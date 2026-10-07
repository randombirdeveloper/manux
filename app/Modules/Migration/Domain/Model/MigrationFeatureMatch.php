<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Model;

class MigrationFeatureMatch
{
    public ?int $id = null;
    public string $run_uuid = '';
    public string $source_plugin_id = '';
    public ?string $target_plugin_id = null;
    public string $match_type = 'unmatched';
    public int $confidence_score = 0;
    public ?string $data_scope = null;
    public ?string $loss_notices = null;
    public string $action_confirmed = 'ignore';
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

    public function getParsedDataScope(): array
    {
        if (empty($this->data_scope)) {
            return [];
        }
        $decoded = json_decode($this->data_scope, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function getParsedLossNotices(): array
    {
        if (empty($this->loss_notices)) {
            return [];
        }
        $decoded = json_decode($this->loss_notices, true);
        return is_array($decoded) ? $decoded : [];
    }
}
