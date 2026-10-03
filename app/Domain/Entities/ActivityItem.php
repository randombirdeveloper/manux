<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class ActivityItem
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public string $type = '';
    public ?int $subject_id = null;
    public ?string $subject_type = null;
    public ?string $data = null;
    public string $visibility = 'everyone';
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
