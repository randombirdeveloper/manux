<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Settings;

class UpdateSettingsCommand
{
    public function __construct(
        public string $key,
        public string $value
    ) {}
}
