<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

class PublishScheduledContentCommand implements CommandInterface
{
    public function __construct()
    {
    }
}
