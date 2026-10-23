<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V3;

use App\Domain\Enums\ApiEnvelopeStatus;
use App\Domain\Enums\ApiVersion;
use App\Http\Controllers\Api\V1\ApiController;
use App\Tenancy\TenantContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

abstract class V3BaseApiController extends ApiController
{
    protected function resolveAuthenticatedUserId(ServerRequestInterface $request): int
    {
        $apiUserId = $request->getAttribute('api_user_id') ?? ($_SESSION['user_id'] ?? 0);
        return is_numeric($apiUserId) ? max(0, (int)$apiUserId) : 0;
    }

    protected function jsonV3(mixed $data, int $statusCode = 200, array $meta = [], array $links = []): ResponseInterface
    {
        $payload = [
            'api_version' => ApiVersion::V3->value,
            'status' => ApiEnvelopeStatus::SUCCESS->value,
            'data' => $data,
            'meta' => array_merge([
                'timestamp' => time(),
                'deprecations' => false,
                'tenant' => TenantContext::getTenantId(),
            ], $meta),
        ];

        if ($links !== []) {
            $payload['links'] = $links;
        }

        return $this->jsonResponse($payload, $statusCode);
    }

    protected function errorV3(string $messageKey, int $statusCode = 400, array $details = []): ResponseInterface
    {
        $payload = [
            'api_version' => ApiVersion::V3->value,
            'status' => ApiEnvelopeStatus::ERROR->value,
            'error' => [
                'code' => $statusCode,
                'message' => __($messageKey),
                'details' => $details,
            ],
            'meta' => [
                'timestamp' => time(),
                'tenant' => TenantContext::getTenantId(),
            ],
        ];

        return $this->jsonResponse($payload, $statusCode);
    }
}
