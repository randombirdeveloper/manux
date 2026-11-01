<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Routing\Export\OpenApiExporter;
use App\Core\Routing\RouteCatalog;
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
        $registry = (array)\App\Core\ConfigLoader::loadFile(\App\Core\Path::routeRegistry());
        $targetFile = \App\Core\Path::base('docs/openapi.yaml');
        $translator = new Translator('en');
        $exporter = new OpenApiExporter($translator->trans('api.documentation.title', [], 'en'), '3.0.0');
        $contents = $exporter->toYaml(RouteCatalog::fromRegistry($registry));
        $written = file_put_contents($targetFile, $contents);

        $jsonFile = \App\Core\Path::public('openapi.json');
        $jsonPayload = (new OpenApiExporter())->export(RouteCatalog::getDefaultInstance());
        file_put_contents($jsonFile, json_encode($jsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);

        if ($written === false) {
            echo __('cli.command_result', ['status' => __('cli.status_error'), 'message' => __('cli.apidocs_generation_failed')]) . PHP_EOL;
            return 1;
        }

        echo __('cli.command_result', ['status' => __('cli.status_ok'), 'message' => __('cli.apidocs_generated_success')]) . PHP_EOL;
        return 0;
    }
}
