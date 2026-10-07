<?php

declare(strict_types=1);

namespace App\Application\Commands;

final class SampleTest6ac2846ca24eeHandler
{
    public function handle(SampleTest6ac2846ca24eeCommand $command): mixed
    {
        return $command->payload;
    }
}
