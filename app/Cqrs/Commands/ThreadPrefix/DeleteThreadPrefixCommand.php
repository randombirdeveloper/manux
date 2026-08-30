<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\ThreadPrefix;

class DeleteThreadPrefixCommand
{
    public function __construct(
        public int $id
    ) {}
}
