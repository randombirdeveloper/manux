<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Config;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class QueryLoggerMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage(false);

        $response = $handler->handle($request);

        $isDebug = (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true') || (class_exists(Config::class) && Config::get('app.debug', false));
        if ($isDebug) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            $memoryMb = round((memory_get_usage(false) - $startMemory) / (1024 * 1024), 2);

            $response = $response
                ->withHeader('X-Debug-Execution-Time', "{$durationMs}ms")
                ->withHeader('X-Debug-Memory-Usage', "{$memoryMb}MB");
        }

        return $response;
    }
}
