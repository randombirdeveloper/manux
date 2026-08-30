<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin\Entities;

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
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
