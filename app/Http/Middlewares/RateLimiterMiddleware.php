<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Cache\Cache;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\RateLimitExceededException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RateLimiterMiddleware implements MiddlewareInterface
{
    private Cache $cache;
    private int $maxAttempts;
    private int $decaySeconds;
    private string $prefix;

    public function __construct(?Cache $cache = null, int $maxAttempts = 300, int $decaySeconds = 60, string $prefix = 'global')
    {
        $this->cache = $cache ?? new Cache();
        $this->maxAttempts = $maxAttempts;
        $this->decaySeconds = $decaySeconds;
        $this->prefix = $prefix;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()?->getPath() ?? '';
        if (str_starts_with($path, '/assets/') || str_starts_with($path, '/themes/') || preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf|eot)$/i', $path)) {
            return $handler->handle($request);
        }

        $clientIp = $request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1';
        $userId = $request->getAttribute('user_id');
        $identifier = $userId ? "user_{$userId}" : "ip_{$clientIp}";
        $key = 'rate_limit_' . $this->prefix . '_' . md5($identifier);

        $hits = (int)$this->cache->get($key, 0);

        if ($hits >= $this->maxAttempts) {
            $headers = [
                'X-RateLimit-Limit' => (string)$this->maxAttempts,
                'X-RateLimit-Remaining' => '0',
                'X-RateLimit-Reset' => (string)(time() + $this->decaySeconds),
                'Retry-After' => (string)$this->decaySeconds,
            ];

            $msg = __('messages.too_many_requests');
            if ($msg === 'messages.too_many_requests') {
                $msg = 'Çok fazla istek gönderildi. Lütfen daha sonra tekrar deneyiniz.';
            }

            $exception = new RateLimitExceededException($this->decaySeconds, $msg, 0, null, $headers);
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();

            return $exceptionHandler->handle($exception, $request);
        }

        $hits++;
        $this->cache->set($key, $hits, $this->decaySeconds);

        $response = $handler->handle($request);

        $remaining = max(0, $this->maxAttempts - $hits);

        return $response
            ->withHeader('X-RateLimit-Limit', (string)$this->maxAttempts)
            ->withHeader('X-RateLimit-Remaining', (string)$remaining)
            ->withHeader('X-RateLimit-Reset', (string)(time() + $this->decaySeconds));
    }
}
