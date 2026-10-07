<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class ServiceEndpointOverride
{
    public ?int $id = null;
    public ?int $tenant_id = null;
    public string $service_key = '';
    public string $endpoint_key = '';
    public string $url_template = '';
    public bool $is_enabled = true;
    public int $version = 1;
    public ?int $updated_by = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
