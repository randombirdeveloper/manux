<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Routing\Export\OpenApiExporter;
use App\Core\Routing\RouteCatalog;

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
        return (new OpenApiExporter($this->title, $this->version))->export(RouteCatalog::getDefaultInstance());
    }

    public function generateJson(): string
    {
        return (string)json_encode($this->generateSpecArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
