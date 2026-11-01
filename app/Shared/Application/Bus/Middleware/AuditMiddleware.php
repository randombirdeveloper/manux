<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Middleware;

use App\Domain\Entities\AuditLog;
use App\Logging\Logger;
use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;
use Throwable;

final class AuditMiddleware implements MiddlewareInterface
{
    private ClockInterface $clock;

    public function __construct(
        private ?AuditLogRepositoryInterface $auditLogs = null,
        private ?Logger $logger = null,
        ?ClockInterface $clock = null
    ) {
        $this->clock = $clock ?? new SystemClock();
    }

    public function handle(object $command, callable $next): mixed
    {
        $result = $next($command);

        if ($this->auditLogs !== null) {
            $this->recordAuditLog($command);
        }

        return $result;
    }

    private function recordAuditLog(object $command): void
    {
        try {
            $rawClass = get_class($command);
            if (str_contains($rawClass, '@anonymous')) {
                $action = 'AnonymousAction';
            } else {
                $shortName = ($pos = strrpos($rawClass, '\\')) !== false ? substr($rawClass, $pos + 1) : $rawClass;
                $action = substr(str_replace('Command', '', $shortName), 0, 100);
                if ($action === '') {
                    $action = 'AnonymousAction';
                }
            }

            $audit = new AuditLog();
            $audit->user_id = property_exists($command, 'user_id') ? (int)$command->user_id : null;
            $audit->action = $action;
            $audit->ip_address = property_exists($command, 'ip_address') && is_string($command->ip_address) ? $command->ip_address : '127.0.0.1';
            $audit->changes_json = (string)json_encode(['command' => $rawClass], JSON_UNESCAPED_UNICODE);
            $audit->created_at = $this->clock->now()->format('Y-m-d H:i:s');

            $this->auditLogs->save($audit);
        } catch (Throwable $e) {
            if ($this->logger !== null) {
                $this->logger->warning($e->getMessage(), ['command' => get_class($command)]);
            }
        }
    }
}
