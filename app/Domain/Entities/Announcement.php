<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class Announcement
{
    public ?int $id = null;
    public string $title = '';
    public string $content = '';
    public string $type = 'info';
    public string $target_audience = 'all';
    public int $is_dismissable = 1;
    public int|bool $is_active = 1;
    public ?string $start_date = null;
    public ?string $end_date = null;
    public string $publication_status = 'published';
    public ?string $publish_at = null;
    public ?string $published_at = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
