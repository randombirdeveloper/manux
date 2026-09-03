<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use App\Exceptions\HttpException;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ValidationException;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

abstract class ApiController
{
    protected function authenticatedUserId(ServerRequestInterface $request): int
    {
        $userId = (int)$request->getAttribute('auth_user_id', 0);
        if ($userId <= 0 && isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0) {
            $userId = (int)$_SESSION['user_id'];
        }
        if ($userId <= 0) {
            throw new UnauthorizedException(__('errors.unauthorized'));
        }

        return $userId;
    }

    protected function currentUserId(ServerRequestInterface $request): int
    {
        $userId = (int)$request->getAttribute('auth_user_id', 0);
        if ($userId <= 0 && isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0) {
            $userId = (int)$_SESSION['user_id'];
        }

        return max(0, $userId);
    }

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

        return new Psr7Response($statusCode, $headers, is_string($payload) ? $payload : '{}');
    }

    protected function jsonError(string $messageKey, int $statusCode = 400, array $replace = [], array $errors = [], array $headers = []): Psr7Response
    {
        if (function_exists('app') && app()->has(\App\I18n\Translator::class)) {
            $headers['Content-Language'] = app(\App\I18n\Translator::class)->getLocale();
        }
        $message = __($messageKey, $replace);

        $exception = match ($statusCode) {
            404 => new NotFoundException($message, 0, null, $headers),
            401 => new UnauthorizedException($message, 0, null, $headers),
            403 => new ForbiddenException($message, 0, null, $headers),
            422 => new ValidationException($errors ?: ['error' => [$message]], $message, 0, null, $headers),
            default => new HttpException($statusCode, $message, 0, null, $headers),
        };

        $handler = function_exists('app') && app()->has(ExceptionHandler::class)
            ? app(ExceptionHandler::class)
            : new ExceptionHandler();

        return $handler->handle($exception);
    }
}
