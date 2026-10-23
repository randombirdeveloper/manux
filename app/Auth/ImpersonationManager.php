<?php

declare(strict_types=1);

namespace App\Auth;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use Psr\Log\LoggerInterface;

final class ImpersonationManager
{
    private const SESSION_ORIGINAL_ADMIN = 'impersonation_original_admin_id';
    private const SESSION_IMPERSONATED_USER = 'impersonated_user_id';

    public function __construct(
        private readonly ?Connection $connection = null,
        private readonly ?LoggerInterface $logger = null
    ) {
    }

    public function startImpersonation(int $adminId, int $targetUserId, ?string $ipAddress = null): bool
    {
        if ($adminId <= 0 || $targetUserId <= 0 || $adminId === $targetUserId || \App\Security\SuperAdminGuard::isSuperAdmin($targetUserId)) {
            return false;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        \App\Security\SessionManager::regenerate();

        $_SESSION[self::SESSION_ORIGINAL_ADMIN] = $adminId;
        $_SESSION[self::SESSION_IMPERSONATED_USER] = $targetUserId;
        $_SESSION['user_id'] = $targetUserId;

        $this->logAudit('user.impersonate', $adminId, $targetUserId, [
            'admin_id' => $adminId,
            'target_user_id' => $targetUserId,
            'status' => 'started',
        ], $ipAddress);

        return true;
    }

    public function stopImpersonation(?string $ipAddress = null): ?int
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $adminId = $this->getOriginalAdminId();
        $targetUserId = $this->getImpersonatedUserId();

        if ($adminId === null) {
            return null;
        }

        \App\Security\SessionManager::regenerate();
        unset($_SESSION[self::SESSION_ORIGINAL_ADMIN], $_SESSION[self::SESSION_IMPERSONATED_USER]);
        $_SESSION['user_id'] = $adminId;

        if ($targetUserId !== null) {
            $this->logAudit('user.impersonate_stop', $adminId, $targetUserId, [
                'admin_id' => $adminId,
                'target_user_id' => $targetUserId,
                'status' => 'stopped',
            ], $ipAddress);
        }

        return $adminId;
    }

    public function isImpersonating(): bool
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        return isset($_SESSION[self::SESSION_ORIGINAL_ADMIN]) && (int)$_SESSION[self::SESSION_ORIGINAL_ADMIN] > 0;
    }

    public function getOriginalAdminId(): ?int
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $id = $_SESSION[self::SESSION_ORIGINAL_ADMIN] ?? null;
        return $id !== null && (int)$id > 0 ? (int)$id : null;
    }

    public function getImpersonatedUserId(): ?int
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $id = $_SESSION[self::SESSION_IMPERSONATED_USER] ?? null;
        return $id !== null && (int)$id > 0 ? (int)$id : null;
    }

    private function logAudit(string $action, int $adminId, int $targetUserId, array $details, ?string $ipAddress): void
    {
        if ($this->connection === null) {
            return;
        }

        try {
            (new QueryBuilder($this->connection))->table('audit_logs')->insert([
                'user_id' => $adminId,
                'action' => $action,
                'entity_type' => 'user',
                'entity_id' => (string)$targetUserId,
                'changes_json' => (string)json_encode($details),
                'ip_address' => $ipAddress ?? '127.0.0.1',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $exception) {
            ($this->logger ?? new \App\Logging\Logger())->warning(__('errors.general'), ['error' => $exception->getMessage()]);
        }
    }
}
