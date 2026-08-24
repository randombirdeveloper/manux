<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'post_revisions')]
class PostRevision
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $post_id = 0;

    #[Column(type: 'integer')]
    public int $user_id = 0;

    #[Column(type: 'string')]
    public string $old_content = '';

    #[Column(type: 'string')]
    public string $new_content = '';

    #[Column(type: 'string', nullable: true)]
    public ?string $edit_reason = null;

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

