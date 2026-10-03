<?php

declare(strict_types=1);

namespace App\Infrastructure\Documentation;

use App\Core\Routing\Export\OpenApiExporter;
use App\Core\Routing\RouteCatalog;
use App\I18n\Translator;

final class OpenApiGenerator
{
    public function __construct(private readonly ?Translator $translator = null)
    {
    }

    public function generate(array $registry = []): string
    {
        $catalog = RouteCatalog::getDefaultInstance();
        $catalog->ensureLoaded();
        $exporter = new OpenApiExporter();
        return $exporter->toYaml($catalog);
    }
}
