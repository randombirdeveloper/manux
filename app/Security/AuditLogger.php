<?php

declare(strict_types=1);

namespace App\Security;

use App\Database\EntityManager;
use App\Domain\Entities\AuditLog;

class AuditLogger
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function log(string $action, int|string|null $userId, array $details = [], ?string $ipAddress = null): AuditLog
    {
        $log = new AuditLog();
        $log->action = $action;
        $log->user_id = $userId ? (int)$userId : null;
        $log->details = json_encode($details, JSON_UNESCAPED_UNICODE);
        $log->ip_address = $ipAddress ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $log->created_at = date('Y-m-d H:i:s');

        $this->em->save($log);
        return $log;
    }
}

