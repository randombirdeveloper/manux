<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Settings;

use App\Shared\Application\Bus\CommandInterface;

class UpdateSettingsCommand implements CommandInterface
{
    public function __construct(
        public string $key,
        public string $value
    ) {
    }
}
