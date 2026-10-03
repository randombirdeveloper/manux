<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class ThreadRating
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $thread_id = 0;
    public int $user_id = 0;
    public int $rating = 5;
    public string $created_at = '';
    public string $updated_at = '';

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
        if (empty($this->updated_at)) {
            $this->updated_at = date('Y-m-d H:i:s');
        }
    }
}
