<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\ThreadPrefix;

use App\Shared\Application\Bus\CommandInterface;

class DeleteThreadPrefixCommand implements CommandInterface
{
    public function __construct(
        public int $id
    ) {
    }
}
