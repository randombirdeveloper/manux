<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Middleware;

use App\Logging\Logger;
use App\Shared\Application\Bus\CommandInterface;

final class MetricsMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ?Logger $logger = null,
        private float $slowThresholdMs = 200.0
    ) {
    }

    public function handle(object $command, callable $next): mixed
    {
        $start = microtime(true);
        try {
            return $next($command);
        } finally {
            $durationMs = (microtime(true) - $start) * 1000;
            if ($durationMs >= $this->slowThresholdMs && $this->logger !== null) {
                $this->logger->warning(__('errors.slow_query'), [
                    'command' => get_class($command),
                    'duration_ms' => round($durationMs, 2),
                ]);
            }
        }
    }
}
