<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class PostReaction
{
    public ?int $id = null;
    public int $tenant_id = 1;
    public int $post_id = 0;
    public int $user_id = 0;
    public string $reaction_type = 'like';
    public ?string $created_at = null;
}
