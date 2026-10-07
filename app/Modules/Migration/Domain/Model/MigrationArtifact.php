<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Model;

class MigrationArtifact
{
    public ?int $id = null;
    public string $run_uuid = '';
    public string $artifact_type = '';
    public string $file_path = '';
    public int $file_size = 0;
    public string $file_hash = '';
    public ?string $expires_at = null;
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
}
