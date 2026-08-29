<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Tag;

class DeleteTagCommand
{
    public function __construct(
        public int $id
    ) {}
}
