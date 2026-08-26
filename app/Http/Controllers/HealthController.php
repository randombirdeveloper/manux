<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Database\Connection;
use App\Http\Psr7Response;
use App\Search\SearchManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

class HealthController
{
    private ?Connection $connection;
    private ?SearchManager $searchManager;

    public function __construct(?Connection $connection = null, ?SearchManager $searchManager = null)
    {
        $this->connection = $connection;
        $this->searchManager = $searchManager;
    }

    public function healthz(ServerRequestInterface $request): ResponseInterface
    {
        $response = new Psr7Response(200, ['Content-Type' => 'application/json']);
        $response->getBody()->write(json_encode([
            'status' => 'ok',
            'timestamp' => date('c'),
        ], JSON_UNESCAPED_UNICODE));
        return $response;
    }

    public function readyz(ServerRequestInterface $request): ResponseInterface
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'search' => $this->checkSearch(),
            'storage' => is_writable(dirname(__DIR__, 2) . '/storage'),
        ];

        $isReady = !in_array(false, array_values($checks), true);
        $status = $isReady ? 200 : 503;

        $response = new Psr7Response($status, ['Content-Type' => 'application/json']);
        $response->getBody()->write(json_encode([
            'status' => $isReady ? 'ready' : 'not_ready',
            'checks' => $checks,
            'timestamp' => date('c'),
        ], JSON_UNESCAPED_UNICODE));
        return $response;
    }

    private function checkDatabase(): bool
    {
        if ($this->connection === null) {
            return false;
        }

        try {
            $this->connection->query('SELECT 1');
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function checkSearch(): bool
    {
        if ($this->searchManager === null) {
            return false;
        }

        try {
            $this->searchManager->search('threads', 'ping');
            return true;
        } catch (Throwable) {
            return false;
        }
    }
}

