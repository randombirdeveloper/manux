<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class UserPreference
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public string $default_feed_tab = 'community';
    public string $search_view_mode = 'compact';
    public int $revision = 1;
    public string $updated_at = '';
}
