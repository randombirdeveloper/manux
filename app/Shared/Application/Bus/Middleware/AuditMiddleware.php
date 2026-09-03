<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Middleware;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\AuditLog;
use App\Logging\Logger;
use Throwable;

final class AuditMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ?EntityStoreInterface $store = null,
        private ?Logger $logger = null
    ) {
    }

    public function handle(object $command, callable $next): mixed
    {
        $result = $next($command);

        if ($this->store !== null) {
            $this->recordAuditLog($command);
        }

        return $result;
    }

    private function recordAuditLog(object $command): void
    {
        try {
            $rawClass = get_class($command);
            $action = str_replace(['App\\Cqrs\\Commands\\', 'Command'], '', $rawClass);
            if ($action === '') {
                $action = 'AnonymousAction';
            }

            $audit = new AuditLog();
            $audit->user_id = property_exists($command, 'user_id') ? (int)$command->user_id : null;
            $audit->action = $action;
            $audit->ip_address = property_exists($command, 'ip_address') && is_string($command->ip_address) ? $command->ip_address : '127.0.0.1';
            $audit->changes_json = (string)json_encode(['command' => $rawClass], JSON_UNESCAPED_UNICODE);
            $audit->created_at = date('Y-m-d H:i:s');

            $this->store->save($audit);
        } catch (Throwable $e) {
            if ($this->logger !== null) {
                $this->logger->warning($e->getMessage(), ['command' => get_class($command)]);
            }
        }
    }
}
