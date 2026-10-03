<?php

declare(strict_types=1);

namespace App\Plugins\TopicDraftPlugin\Entities;

class TopicDraft
{
    public ?int $id = null;
    public int $user_id = 0;
    public ?int $category_id = null;
    public ?string $title = null;
    public string $content = '';
    public string $draft_type = 'thread';
    public string $content_format = 'legacy_auto';
    public string $tenant_id = '1';
    public ?int $target_id = null;
    public int $revision = 1;
    public int $status = 1;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
