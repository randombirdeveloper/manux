<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class BookmarkNote
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public int $thread_id = 0;
    public string $note = '';
    public int $revision = 1;
    public string $created_at = '';
    public string $updated_at = '';
}
