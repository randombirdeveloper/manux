<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\ThreadPrefix;

use App\Shared\Application\Bus\CommandInterface;

class UpdateThreadPrefixCommand implements CommandInterface
{
    public function __construct(
        public int $id,
        public string $name,
        public string $bgColor = '#6366F1',
        public string $textColor = '#FFFFFF',
        public ?string $icon = null,
        public ?string $cssClass = null,
        public bool $isActive = true,
        public bool $autoLock = false,
        public bool $autoPin = false,
        public int $orderNum = 0,
        public array $categoryIds = [],
        public array $roleIds = []
    ) {
    }
}
