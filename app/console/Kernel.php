<?php

declare(strict_types=1);

namespace App\Console;

class Kernel
{
    private array $commands = [];

    public function handle(array $argv): int
    {
        $commandName = $argv[1] ?? 'help';

        echo "Enterprise Forum Framework CLI\n";
        echo "Command executed: {$commandName}\n";

        return 0;
    }
}
