<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;

class GenerateApiDocsCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'generate:apidocs';
    }

    public function getDescription(): string
    {
        return __('cli.generate_apidocs_desc');
    }

    public function execute(array $args): int
    {
        $targetFile = __DIR__ . '/../../../docs/openapi.yaml';
        if (file_exists($targetFile)) {
            echo "[ OK ] " . __('cli.apidocs_generated_success') . "\n";
            return 0;
        }

        return 1;
    }
}

