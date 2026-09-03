<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V3;

use App\Http\Controllers\Api\V1\ApiController;
use Psr\Http\Message\ResponseInterface;

abstract class V3BaseApiController extends ApiController
{
    protected function jsonV3(mixed $data, int $statusCode = 200, array $meta = []): ResponseInterface
    {
        $payload = [
            'api_version' => 'v3',
            'status' => 'success',
            'data' => $data,
            'meta' => array_merge([
                'timestamp' => time(),
                'deprecations' => false,
            ], $meta),
        ];

        return $this->jsonResponse($payload, $statusCode);
    }

    protected function errorV3(string $messageKey, int $statusCode = 400, array $details = []): ResponseInterface
    {
        $payload = [
            'api_version' => 'v3',
            'status' => 'error',
            'error' => [
                'code' => $statusCode,
                'message' => __($messageKey),
                'details' => $details,
            ],
            'meta' => [
                'timestamp' => time(),
            ],
        ];

        return $this->jsonResponse($payload, $statusCode);
    }
}
