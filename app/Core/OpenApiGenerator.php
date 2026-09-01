<?php

declare(strict_types=1);

namespace App\Core;

class OpenApiGenerator implements OpenApiGeneratorInterface
{
    private string $title;
    private string $version;

    public function __construct(string $title = 'Enterprise Forum API', string $version = '2.0.0')
    {
        $this->title = $title;
        $this->version = $version;
    }

    public function generateSpecArray(): array
    {
        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => $this->title,
                'version' => $this->version,
            ],
            'paths' => [
                '/api/v1/health' => [
                    'get' => [
                        'summary' => 'System Health Check',
                        'responses' => [
                            '200' => [
                                'description' => 'Healthy',
                            ],
                        ],
                    ],
                ],
            ],
            'components' => [
                'securitySchemes' => [
                    'BearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                    ],
                ],
            ],
        ];
    }

    public function generateJson(): string
    {
        return (string)json_encode($this->generateSpecArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
