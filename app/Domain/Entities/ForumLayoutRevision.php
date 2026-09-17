<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class ForumLayoutRevision
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public string $theme_name = 'default';
    public string $mode = 'classic';
    public int $version = 1;
    public int $author_id = 0;
    public ?string $note = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
