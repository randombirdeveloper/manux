<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Tag;

use App\Shared\Application\Bus\CommandInterface;

class DeleteTagCommand implements CommandInterface
{
    public function __construct(
        public int $id
    ) {
    }
}
