<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin\Entities;

use App\Domain\Enums\AttachmentStatus;

class Attachment
{
    public ?int $id = null;
    public ?int $thread_id = null;
    public ?int $post_id = null;
    public int $user_id = 0;
    public string $file_name = '';
    public string $file_path = '';
    public int $file_size = 0;
    public string $mime_type = 'application/octet-stream';
    public string $file_hash = '';
    public int $download_count = 0;
    public ?string $original_name = null;
    public ?string $extension = null;
    public int $is_image = 0;
    public ?string $thumbnail_path = null;
    public int $sort_order = 0;
    public int $status = AttachmentStatus::PENDING->value;
    public ?string $updated_at = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }

    public function setStatus(AttachmentStatus|int $status): void
    {
        $this->status = $status instanceof AttachmentStatus ? $status->value : $status;
    }

    public function getStatus(): AttachmentStatus
    {
        return AttachmentStatus::from($this->status);
    }

    public function isImage(): bool
    {
        return $this->is_image === 1;
    }

    public function isPending(): bool
    {
        return $this->status === AttachmentStatus::PENDING->value;
    }

    public function isActive(): bool
    {
        return $this->status === AttachmentStatus::ACTIVE->value;
    }
}
