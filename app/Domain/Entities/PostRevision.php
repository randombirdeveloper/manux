<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class PostRevision
{
    public ?int $id = null;
    public int $post_id = 0;
    public int $user_id = 0;
    public string $old_content = '';
    public string $new_content = '';
    public ?string $edit_reason = null;
    public string $content_format = 'legacy_auto';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
