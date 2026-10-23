<?php

declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Core\Config;
use App\Core\Container;
use App\Http\Psr7Response;
use App\Services\System\HostingTaskRunner;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class SystemCronController
{
    private HostingTaskRunner $runner;

    public function __construct(?HostingTaskRunner $runner = null)
    {
        $this->runner = $runner ?? Container::getInstance()->get(HostingTaskRunner::class);
    }

    public function run(ServerRequestInterface $request): ResponseInterface
    {
        $expectedToken = $this->resolveExpectedToken();
        $providedToken = $this->extractProvidedToken($request);

        if ($expectedToken !== '' && ($providedToken === '' || !hash_equals($expectedToken, $providedToken))) {
            return new Psr7Response(
                401,
                ['Content-Type' => 'application/json'],
                (string)json_encode([
                    'status' => 'error',
                    'message' => __('errors.unauthorized'),
                ], JSON_UNESCAPED_UNICODE)
            );
        }

        $query = $request->getQueryParams();
        $maxSeconds = max(1, min(55, (int)($query['max_seconds'] ?? 25)));
        $maxJobs = max(1, min(100, (int)($query['max_jobs'] ?? 25)));
        $outboxBatch = max(1, min(100, (int)($query['outbox_batch'] ?? 50)));

        $result = $this->runner->run($maxSeconds, $maxJobs, $outboxBatch, true);

        return new Psr7Response(
            200,
            ['Content-Type' => 'application/json'],
            (string)json_encode([
                'status' => 'ok',
                'data' => $result,
            ], JSON_UNESCAPED_UNICODE)
        );
    }

    private function resolveExpectedToken(): string
    {
        $envCronToken = (string)($_ENV['CRON_SECRET_TOKEN'] ?? getenv('CRON_SECRET_TOKEN') ?: '');
        $configured = trim((string)Config::get('system.cron_token', $envCronToken));
        if ($configured !== '') {
            return $configured;
        }

        $appKey = trim((string)($_ENV['APP_KEY'] ?? getenv('APP_KEY') ?: ''));
        if ($appKey !== '') {
            return hash_hmac('sha256', 'hosting_cron', $appKey);
        }

        return '';
    }

    private function extractProvidedToken(ServerRequestInterface $request): string
    {
        $queryToken = trim((string)($request->getQueryParams()['token'] ?? ''));
        if ($queryToken !== '') {
            return $queryToken;
        }

        $authHeader = trim($request->getHeaderLine('Authorization'));
        if (str_starts_with($authHeader, 'Bearer ')) {
            return trim(substr($authHeader, 7));
        }

        return trim($request->getHeaderLine('X-Cron-Token'));
    }
}
