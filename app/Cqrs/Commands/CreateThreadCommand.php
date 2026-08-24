<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

class CreateThreadCommand
{
    public function __construct(
        public int $category_id,
        public int $user_id,
        public string $title,
        public string $content
    ) {}
}

