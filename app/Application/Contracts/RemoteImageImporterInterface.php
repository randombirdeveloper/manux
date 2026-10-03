<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\EditorMedia;

interface RemoteImageImporterInterface
{
    public function import(
        string $url,
        ?string $alt = null,
        ?string $caption = null,
        ?int $userId = null,
        string $tenantId = 'default'
    ): EditorMedia;
}
