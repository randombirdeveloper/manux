<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Infrastructure\Documentation\OpenApiGenerator;
use App\I18n\Translator;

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
        $registry = require __DIR__ . '/../../../routes/route_registry.php';
        $targetFile = __DIR__ . '/../../../docs/openapi.yaml';
        $contents = (new OpenApiGenerator(new Translator('en')))->generate($registry);
        $written = file_put_contents($targetFile, $contents);
        if ($written === false) {
            echo __('cli.command_result', ['status' => __('cli.status_error'), 'message' => __('cli.apidocs_generation_failed')]) . PHP_EOL;
            return 1;
        }

        echo __('cli.command_result', ['status' => __('cli.status_ok'), 'message' => __('cli.apidocs_generated_success')]) . PHP_EOL;
        return 0;
    }
}
