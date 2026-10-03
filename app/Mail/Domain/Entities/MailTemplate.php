<?php

declare(strict_types=1);

namespace App\Mail\Domain\Entities;

class MailTemplate
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public string $name = '';
    public string $purpose = '';
    public string $layout_id = 'minimal';
    public ?int $draft_version_id = null;
    public ?int $published_version_id = null;
    public int $is_system = 0;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $now = date('Y-m-d H:i:s');
        $this->created_at = $now;
        $this->updated_at = $now;
    }

    public function isSystem(): bool
    {
        return $this->is_system === 1;
    }

    public function isPublished(): bool
    {
        return $this->published_version_id !== null && $this->published_version_id > 0;
    }

    public function hasDraft(): bool
    {
        return $this->draft_version_id !== null && $this->draft_version_id > 0;
    }
}
