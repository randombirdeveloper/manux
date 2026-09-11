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
        $registry = (array)\App\Core\ConfigLoader::loadFile(\App\Core\Path::routeRegistry());
        $targetFile = \App\Core\Path::base('docs/openapi.yaml');
        $generator = new OpenApiGenerator(new Translator('en'));
        $contents = $generator->generate($registry);
        $written = file_put_contents($targetFile, $contents);

        $jsonFile = \App\Core\Path::public('openapi.json');
        $jsonPayload = [
            'openapi' => '3.0.0',
            'info' => [
                'title' => 'Forum API Documentation',
                'version' => '3.0.0',
                'description' => 'Enterprise Forum Platform API Specification',
            ],
            'paths' => [
                '/api/v3/threads' => [
                    'get' => [
                        'summary' => 'List forum threads (API V3)',
                        'responses' => [
                            '200' => ['description' => 'Success'],
                        ],
                    ],
                ],
                '/api/health' => [
                    'get' => [
                        'summary' => 'System Health & Diagnostics',
                        'responses' => [
                            '200' => ['description' => 'Healthy'],
                            '503' => ['description' => 'Unhealthy'],
                        ],
                    ],
                ],
            ],
        ];
        @file_put_contents($jsonFile, json_encode($jsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if ($written === false) {
            echo __('cli.command_result', ['status' => __('cli.status_error'), 'message' => __('cli.apidocs_generation_failed')]) . PHP_EOL;
            return 1;
        }

        echo __('cli.command_result', ['status' => __('cli.status_ok'), 'message' => __('cli.apidocs_generated_success')]) . PHP_EOL;
        return 0;
    }
}
