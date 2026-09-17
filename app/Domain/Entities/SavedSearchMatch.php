<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class SavedSearchMatch
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $saved_search_id = 0;
    public int $search_revision = 1;
    public string $result_type = 'thread';
    public int $result_id = 0;
    public ?string $notified_at = null;
    public string $created_at = '';
}
