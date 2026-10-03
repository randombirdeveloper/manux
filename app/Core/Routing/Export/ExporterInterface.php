<?php

declare(strict_types=1);

namespace App\Core\Routing\Export;

use App\Core\Routing\RouteCatalog;

interface ExporterInterface
{
    public function export(RouteCatalog $catalog): array;

    public function getDefaultFilename(): string;
}
