<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'roles')]
class Role
{
    public const ROLE_SUPER_ADMIN = 1;
    public const ROLE_ADMIN = 2;
    public const ROLE_MODERATOR = 3;
    public const ROLE_VIP = 4;
    public const ROLE_MEMBER = 5;
    public const ROLE_BANNED = 6;
    public const ROLE_GUEST = 7;

    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'string')]
    public string $name = '';

    #[Column(type: 'string')]
    public string $slug = '';

    #[Column(type: 'string', nullable: true)]
    public ?string $description = null;

    #[Column(type: 'boolean')]
    public bool $is_system = false;

    #[Column(type: 'string', nullable: true)]
    public ?string $badge = null;

    #[Column(type: 'string')]
    public string $created_at = '';

    #[Column(type: 'string')]
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }

    public function getBadgeData(): array
    {
        if (!empty($this->badge)) {
            $decoded = json_decode($this->badge, true);
            if (is_array($decoded)) {
                return [
                    'text' => (string)($decoded['text'] ?? $this->name),
                    'css' => (string)($decoded['css'] ?? 'bg-brand-600 text-white border-brand-600'),
                ];
            }
        }

        return [
            'text' => $this->name,
            'css' => 'bg-brand-600 text-white border-brand-600',
        ];
    }
}
