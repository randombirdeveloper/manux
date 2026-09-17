<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class BookmarkCollection
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public string $name = '';
    public string $created_at = '';
    public string $updated_at = '';
}
