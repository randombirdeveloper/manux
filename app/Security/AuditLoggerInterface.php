<?php

declare(strict_types=1);

namespace App\Security;

use App\Domain\Entities\AuditLog;

interface AuditLoggerInterface
{
    public function log(string $action, int|string|null $userId, array $details = [], ?string $ipAddress = null): AuditLog;
}
