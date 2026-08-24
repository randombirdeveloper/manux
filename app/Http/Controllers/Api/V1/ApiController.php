<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ForbiddenException;
use App\Exceptions\HttpException;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ValidationException;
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
        if (function_exists('app') && app()->has(\App\I18n\Translator::class)) {
            $headers['Content-Language'] = app(\App\I18n\Translator::class)->getLocale();
        }

        return new Psr7Response($statusCode, $headers, $payload);
    }

    protected function jsonError(string $messageKey, int $statusCode = 400, array $replace = [], array $errors = [], array $headers = []): Psr7Response
    {
        $message = __($messageKey, $replace);

        match ($statusCode) {
            404 => throw new NotFoundException($message, 0, null, $headers),
            401 => throw new UnauthorizedException($message, 0, null, $headers),
            403 => throw new ForbiddenException($message, 0, null, $headers),
            422 => throw new ValidationException($errors ?: ['error' => [$message]], $message, 0, null, $headers),
            default => throw new HttpException($statusCode, $message, 0, null, $headers),
        };
    }
}
