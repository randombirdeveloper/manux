<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class BookmarkCollectionItem
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $collection_id = 0;
    public int $user_id = 0;
    public int $thread_id = 0;
    public string $created_at = '';
}
