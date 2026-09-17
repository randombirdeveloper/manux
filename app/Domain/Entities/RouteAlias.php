<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class RouteAlias
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public string $http_method = 'GET';
    public string $source_path_pattern = '';
    public string $target_route_name = '';
    public ?string $source_locale = null;
    public int $created_revision = 1;
    public int $is_active = 1;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenant_id,
            'http_method' => $this->http_method,
            'source_path_pattern' => $this->source_path_pattern,
            'target_route_name' => $this->target_route_name,
            'source_locale' => $this->source_locale,
            'created_revision' => $this->created_revision,
            'is_active' => (bool)$this->is_active,
            'created_at' => $this->created_at,
        ];
    }
}
