<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Auth\JwtManager;
use App\Auth\PersonalAccessToken;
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
    protected ?PersonalAccessToken $patManager = null;
    protected ?JwtManager $jwtManager = null;

    public function __construct(
        ?PersonalAccessToken $patManager = null,
        ?JwtManager $jwtManager = null
    ) {
        $this->patManager = $patManager;
        $this->jwtManager = $jwtManager;
    }

    protected function resolveService(string $id): mixed
    {
        return \App\Core\Container::getInstance()->get($id);
    }

    protected function resolveOptionalService(string $id): mixed
    {
        $container = \App\Core\Container::getInstance();
        return $container->has($id) ? $container->get($id) : null;
    }

    protected function authenticatedUserId(ServerRequestInterface $request): int
    {
        $userId = $this->currentUserId($request);
        if ($userId <= 0) {
            throw new UnauthorizedException(__('errors.unauthorized'));
        }

        return $userId;
    }

    protected function currentUserId(ServerRequestInterface $request): int
    {
        $userId = $request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id');
        if (is_numeric($userId) && (int)$userId > 0) {
            return (int)$userId;
        }

        $principal = $request->getAttribute('principal');
        if ($principal instanceof \App\Auth\RequestPrincipal && $principal->isAuthenticated()) {
            return $principal->getUserId();
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $sessId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? null;
            if (is_numeric($sessId) && (int)$sessId > 0) {
                return (int)$sessId;
            }
        }

        return 0;
    }

    protected function jsonResponse(array $data = [], int $statusCode = 200, array $headers = []): Psr7Response
    {
        $body = [
            'success' => $statusCode >= 200 && $statusCode < 300,
            'data' => $data,
        ];
        if (isset($data['token'])) {
            $body['token'] = $data['token'];
            $body['access_token'] = $data['token'];
        } elseif (isset($data['access_token'])) {
            $body['token'] = $data['access_token'];
            $body['access_token'] = $data['access_token'];
        }
        $inner = isset($data['data']) && is_array($data['data']) ? $data['data'] : (isset($data['data']) && is_object($data['data']) ? get_object_vars($data['data']) : []);
        foreach (['error', 'id', 'email', 'reputation', 'username', 'content', 'html', 'title', 'user', 'message', 'status'] as $key) {
            if (isset($data[$key])) {
                $body[$key] = $data[$key];
            } elseif (isset($inner[$key])) {
                $body[$key] = $inner[$key];
            }
        }
        foreach (['unread_count', 'balance', 'revision'] as $intKey) {
            if (isset($data[$intKey])) {
                $body[$intKey] = (int)$data[$intKey];
            } elseif (isset($inner[$intKey])) {
                $body[$intKey] = (int)$inner[$intKey];
            }
        }
        if (isset($data['bypassed']) || isset($inner['bypassed'])) {
            $body['bypassed'] = (bool)($data['bypassed'] ?? $inner['bypassed']);
        }
        if (isset($data['redirect']) || isset($inner['redirect'])) {
            $body['redirect'] = (string)($data['redirect'] ?? $inner['redirect']);
        }

        $headers['Content-Type'] = 'application/json; charset=utf-8';
        $headers['Content-Language'] = \App\Domain\LocaleContext::get();

        return new Psr7Response($statusCode, $headers, (string)json_encode($body, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    protected function jsonError(string $messageKey, int $statusCode = 400, array $replace = [], array $errors = [], array $headers = []): Psr7Response
    {
        $headers['Content-Language'] = \App\Domain\LocaleContext::get();
        $message = __($messageKey, $replace);

        $exception = match ($statusCode) {
            404 => new NotFoundException($message, 0, null, $headers),
            401 => new UnauthorizedException($message, 0, null, $headers),
            403 => new ForbiddenException($message, 0, null, $headers),
            422 => new ValidationException($errors ?: ['error' => [$message]], $message, 0, null, $headers),
            default => new HttpException($statusCode, $message, 0, null, $headers),
        };

        $handler = new ExceptionHandler();

        return $handler->handle($exception);
    }
}
