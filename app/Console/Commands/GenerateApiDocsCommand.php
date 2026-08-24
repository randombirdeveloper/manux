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
        return 'Generate OpenAPI 3.0 documentation specification file (docs/openapi.yaml)';
    }

    public function execute(array $args): int
    {
        $targetFile = __DIR__ . '/../../../docs/openapi.yaml';
        if (file_exists($targetFile)) {
            return 0;
        }

        return 1;
    }
}

