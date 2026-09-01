<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface AuditReaderInterface
{
    public function getLatestLogs(int $limit = 50): array;
}
