<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;

abstract class ApiController
{
    protected function jsonResponse(array $data = [], int $statusCode = 200, array $headers = []): Psr7Response
    {
        $payload = json_encode([
            'success' => $statusCode >= 200 && $statusCode < 300,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $headers['Content-Type'] = 'application/json; charset=utf-8';
        return new Psr7Response($statusCode, $headers, $payload);
    }

    protected function jsonError(string $messageKey, int $statusCode = 400, array $errors = [], array $headers = []): Psr7Response
    {
        $payload = json_encode([
            'success' => false,
            'message' => __($messageKey),
            'errors' => $errors,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $headers['Content-Type'] = 'application/json; charset=utf-8';
        return new Psr7Response($statusCode, $headers, $payload);
    }
}
