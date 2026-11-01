<?php

declare(strict_types=1);

namespace App\Core\Routing\Export;

use App\Core\Routing\RouteCatalog;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;

final class OpenApiExporter implements ExporterInterface
{
    private string $title;
    private string $version;
    private string $description;

    public function __construct(
        ?string $title = null,
        string $version = '3.0.0',
        ?string $description = null
    ) {
        $translatedTitle = function_exists('__') ? __('api.documentation.title', [], 'en') : null;
        $this->title = $title ?? ($translatedTitle && $translatedTitle !== 'api.documentation.title' ? $translatedTitle : 'Manux API');
        $this->version = $version;
        $this->description = $description ?? 'Manux API Specification';
    }

    public function export(RouteCatalog $catalog): array
    {
        $catalog->ensureLoaded();
        $routes = $catalog->forScope(RouteScope::API);

        $paths = [];

        foreach ($routes as $route) {
            $path = $this->resolvePath($route);
            if ($path === '') {
                continue;
            }

            if (!isset($paths[$path])) {
                $paths[$path] = [];
            }

            $pathParams = $this->extractPathParameters($path);

            foreach ($route->getMethods() as $method) {
                $httpMethod = strtolower($method);
                $operation = [
                    'operationId' => $route->getName(),
                    'summary' => $this->formatSummary($route->getName()),
                    'tags' => [$this->resolveTag($route)],
                ];

                if (!empty($pathParams)) {
                    $operation['parameters'] = $pathParams;
                }

                if ($route->isAuthenticated()) {
                    $operation['security'] = [
                        ['BearerAuth' => []],
                    ];
                } else {
                    $operation['security'] = [];
                }

                $permission = $route->getPermission();
                if ($permission !== null && $permission !== '') {
                    $operation['x-required-permission'] = $permission;
                }

                $plugin = $route->getPlugin();
                if ($plugin !== null && $plugin !== '') {
                    $operation['x-plugin'] = $plugin;
                }

                $operation['responses'] = $this->formatResponses($route);

                $paths[$path][$httpMethod] = $operation;
            }
        }

        ksort($paths);

        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => $this->title,
                'version' => $this->version,
                'description' => $this->description,
            ],
            'paths' => $paths,
            'components' => [
                'securitySchemes' => [
                    'BearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'JWT',
                    ],
                ],
                'schemas' => [
                    'ProblemDetails' => [
                        'type' => 'object',
                        'required' => ['type', 'title', 'status', 'detail', 'instance'],
                        'properties' => [
                            'type' => ['type' => 'string'],
                            'title' => ['type' => 'string'],
                            'status' => ['type' => 'integer'],
                            'detail' => ['type' => 'string'],
                            'instance' => ['type' => 'string'],
                        ],
                    ],
                ],
                'responses' => [
                    'Problem' => [
                        'description' => function_exists('__') ? __('api.documentation.problem_response', [], 'en') : 'Problem Details RFC7807 Error Response',
                        'content' => [
                            'application/problem+json' => [
                                'schema' => [
                                    '$ref' => '#/components/schemas/ProblemDetails',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function getDefaultFilename(): string
    {
        return 'docs/openapi.yaml';
    }

    public function toYaml(RouteCatalog $catalog): string
    {
        $data = $this->export($catalog);
        $lines = [];

        $lines[] = 'openapi: ' . $data['openapi'];
        $lines[] = 'info:';
        $lines[] = '  title: ' . json_encode($data['info']['title'], JSON_UNESCAPED_UNICODE);
        $lines[] = '  version: ' . json_encode($data['info']['version'], JSON_UNESCAPED_UNICODE);
        $lines[] = '  description: ' . json_encode($data['info']['description'], JSON_UNESCAPED_UNICODE);
        $lines[] = 'paths:';

        foreach ($data['paths'] as $path => $methods) {
            $lines[] = '  ' . $path . ':';
            foreach ($methods as $method => $op) {
                $lines[] = '    ' . $method . ':';
                $lines[] = '      operationId: ' . $op['operationId'];
                $lines[] = '      summary: ' . json_encode($op['summary'], JSON_UNESCAPED_UNICODE);
                $lines[] = '      tags:';
                foreach ($op['tags'] as $tag) {
                    $lines[] = '        - ' . json_encode($tag, JSON_UNESCAPED_UNICODE);
                }

                if (isset($op['parameters'])) {
                    $lines[] = '      parameters:';
                    foreach ($op['parameters'] as $param) {
                        $lines[] = '        - name: ' . $param['name'];
                        $lines[] = '          in: ' . $param['in'];
                        $lines[] = '          required: ' . ($param['required'] ? 'true' : 'false');
                        $lines[] = '          schema:';
                        $lines[] = '            type: ' . $param['schema']['type'];
                    }
                }

                $lines[] = '      security:';
                if (!empty($op['security'])) {
                    $lines[] = '        - BearerAuth: []';
                } else {
                    $lines[] = '        []';
                }

                if (isset($op['x-required-permission'])) {
                    $lines[] = '      x-required-permission: ' . $op['x-required-permission'];
                }

                if (isset($op['x-plugin'])) {
                    $lines[] = '      x-plugin: ' . $op['x-plugin'];
                }

                $lines[] = '      responses:';
                foreach ($op['responses'] as $code => $resp) {
                    $lines[] = "        '{$code}':";
                    if (isset($resp['$ref'])) {
                        $lines[] = '          $ref: ' . json_encode($resp['$ref'], JSON_UNESCAPED_SLASHES);
                    } else {
                        $lines[] = '          description: ' . json_encode($resp['description'] ?? 'Response', JSON_UNESCAPED_UNICODE);
                    }
                }
            }
        }

        $lines[] = 'components:';
        $lines[] = '  securitySchemes:';
        $lines[] = '    BearerAuth:';
        $lines[] = '      type: http';
        $lines[] = '      scheme: bearer';
        $lines[] = '      bearerFormat: JWT';
        $lines[] = '  schemas:';
        $lines[] = '    ProblemDetails:';
        $lines[] = '      type: object';
        $lines[] = '      required: [type, title, status, detail, instance]';
        $lines[] = '  responses:';
        $lines[] = '    Problem:';
        $lines[] = '      description: ' . json_encode($data['components']['responses']['Problem']['description'], JSON_UNESCAPED_UNICODE);
        $lines[] = '      content:';
        $lines[] = '        application/problem+json:';
        $lines[] = '          schema:';
        $lines[] = '            $ref: "#/components/schemas/ProblemDetails"';

        return implode(PHP_EOL, $lines) . PHP_EOL;
    }

    private function resolvePath(RouteDefinition $route): string
    {
        $path = $route->getPath();
        if ($path !== null && $path !== '') {
            return $path;
        }

        $name = str_replace('.', '/', $route->getName());
        return '/api/' . $name;
    }

    private function extractPathParameters(string $path): array
    {
        $params = [];
        if (preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $path, $matches)) {
            foreach ($matches[1] as $paramName) {
                $params[] = [
                    'name' => $paramName,
                    'in' => 'path',
                    'required' => true,
                    'schema' => [
                        'type' => ($paramName === 'id' || str_ends_with($paramName, 'Id')) ? 'integer' : 'string',
                    ],
                ];
            }
        }

        return $params;
    }

    private function resolveTag(RouteDefinition $route): string
    {
        $plugin = $route->getPlugin();
        if ($plugin !== null && $plugin !== '') {
            return ucfirst($plugin);
        }

        $parts = explode('.', $route->getName());
        if (count($parts) > 1) {
            return ucfirst($parts[0]);
        }

        return 'General';
    }

    private function formatSummary(string $name): string
    {
        $formatted = str_replace(['.', '_', '-'], ' ', $name);
        return ucfirst($formatted);
    }

    private function formatResponses(RouteDefinition $route): array
    {
        $customResponses = $route->getResponses();
        $responses = [];

        $successList = $customResponses['success'] ?? [200];
        foreach ($successList as $status) {
            $responses[(string)$status] = [
                'description' => function_exists('__') ? __('api.documentation.successful_response', [], 'en') : 'Successful operation',
            ];
        }

        $errorList = $customResponses['errors'] ?? ($route->isAuthenticated() ? [401, 403, 404, 500] : [400, 404, 500]);
        foreach ($errorList as $status) {
            $responses[(string)$status] = [
                '$ref' => '#/components/responses/Problem',
            ];
        }

        return $responses;
    }
}
