<?php

declare(strict_types=1);

namespace App\Infrastructure\Documentation;

use App\I18n\Translator;

final class OpenApiGenerator
{
    public function __construct(private readonly Translator $translator)
    {
    }

    public function generate(array $registry): string
    {
        $lines = [
            'openapi: 3.0.3',
            'info:',
            '  title: ' . $this->translator->trans('api.documentation.title'),
            '  version: 2.0.0',
            'paths:',
        ];

        $apiRoutes = array_filter($registry, static fn(array $route): bool => ($route['scope'] ?? 'web') === 'api');
        uasort($apiRoutes, static function (array $left, array $right): int {
            return [$left['path'], $left['methods'][0]] <=> [$right['path'], $right['methods'][0]];
        });

        $currentPath = null;
        foreach ($apiRoutes as $route) {
            $path = (string)$route['path'];
            if ($currentPath !== $path) {
                $lines[] = '  ' . $path . ':';
                $currentPath = $path;
            }

            foreach ($route['methods'] as $method) {
                $method = strtolower((string)$method);
                $lines[] = '    ' . $method . ':';
                $lines[] = '      operationId: ' . $route['name'];
                $lines[] = '      security:';
                $lines[] = ($route['authenticated'] ?? false) === true ? '        - BearerAuth: []' : '        []';
                if (is_string($route['permission'] ?? null) && $route['permission'] !== '') {
                    $lines[] = '      x-required-permission: ' . $route['permission'];
                }
                $lines[] = '      responses:';
                foreach ($route['responses']['success'] ?? [200] as $successStatus) {
                    $lines[] = "        '{$successStatus}':";
                    $lines[] = '          description: ' . $this->translator->trans('api.documentation.successful_response');
                }
                foreach ($route['responses']['errors'] ?? [] as $errorStatus) {
                    $lines[] = "        '{$errorStatus}':";
                    $lines[] = '          $ref: "#/components/responses/Problem"';
                }
            }
        }

        array_push(
            $lines,
            'components:',
            '  securitySchemes:',
            '    BearerAuth:',
            '      type: http',
            '      scheme: bearer',
            '  schemas:',
            '    ProblemDetails:',
            '      type: object',
            '      required: [type, title, status, detail, instance]',
            '  responses:',
            '    Problem:',
            '      description: ' . $this->translator->trans('api.documentation.problem_response'),
            '      content:',
            '        application/problem+json:',
            '          schema:',
            '            $ref: "#/components/schemas/ProblemDetails"'
        );

        return implode(PHP_EOL, $lines) . PHP_EOL;
    }
}
