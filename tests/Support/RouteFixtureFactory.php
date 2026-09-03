<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Psr7Request;

final class RouteFixtureFactory
{
    public static function createRequest(
        string $method = 'GET',
        string $path = '/',
        array $queryParams = [],
        array $parsedBody = [],
        array $headers = [],
        ?int $userId = null,
        ?int $roleId = null,
        string $csrfToken = 'test-valid-csrf-token'
    ): Psr7Request {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['csrf_token'] = $csrfToken;
        if ($userId !== null) {
            $_SESSION['user_id'] = $userId;
            $_SESSION['role_id'] = $roleId ?? 1;
            $_SESSION['username'] = 'user_' . $userId;
        } else {
            unset($_SESSION['user_id'], $_SESSION['role_id'], $_SESSION['username']);
        }

        if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            if (!isset($headers['X-CSRF-Token']) && !isset($parsedBody['csrf_token'])) {
                $headers['X-CSRF-Token'] = $csrfToken;
            }
        }

        $rawBody = $parsedBody !== [] ? (string)json_encode($parsedBody) : '';
        $request = new Psr7Request($method, $path, $headers, $rawBody);
        if ($queryParams !== []) {
            $request = $request->withQueryParams($queryParams);
        }
        if ($parsedBody !== []) {
            $request = $request->withParsedBody($parsedBody);
        }
        return $request;
    }
}
