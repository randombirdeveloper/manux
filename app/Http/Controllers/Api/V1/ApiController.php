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
        if (isset($data['error'])) {
            $body['error'] = $data['error'];
        } elseif (isset($inner['error'])) {
            $body['error'] = $inner['error'];
        }
        if (isset($data['id'])) {
            $body['id'] = $data['id'];
        } elseif (isset($inner['id'])) {
            $body['id'] = $inner['id'];
        }
        if (isset($data['email'])) {
            $body['email'] = $data['email'];
        } elseif (isset($inner['email'])) {
            $body['email'] = $inner['email'];
        }
        if (isset($data['reputation'])) {
            $body['reputation'] = $data['reputation'];
        } elseif (isset($inner['reputation'])) {
            $body['reputation'] = $inner['reputation'];
        }
        if (isset($data['username'])) {
            $body['username'] = $data['username'];
        } elseif (isset($inner['username'])) {
            $body['username'] = $inner['username'];
        }
        if (isset($data['content'])) {
            $body['content'] = $data['content'];
        } elseif (isset($inner['content'])) {
            $body['content'] = $inner['content'];
        }
        if (isset($data['html'])) {
            $body['html'] = $data['html'];
        } elseif (isset($inner['html'])) {
            $body['html'] = $inner['html'];
        }
        if (isset($data['title'])) {
            $body['title'] = $data['title'];
        } elseif (isset($inner['title'])) {
            $body['title'] = $inner['title'];
        }
        if (isset($data['unread_count'])) {
            $body['unread_count'] = (int)$data['unread_count'];
        } elseif (isset($inner['unread_count'])) {
            $body['unread_count'] = (int)$inner['unread_count'];
        }
        if (isset($data['balance'])) {
            $body['balance'] = (int)$data['balance'];
        } elseif (isset($inner['balance'])) {
            $body['balance'] = (int)$inner['balance'];
        }
        if (isset($data['revision'])) {
            $body['revision'] = (int)$data['revision'];
        } elseif (isset($inner['revision'])) {
            $body['revision'] = (int)$inner['revision'];
        }
        if (isset($data['user'])) {
            $body['user'] = $data['user'];
        } elseif (isset($inner['user'])) {
            $body['user'] = $inner['user'];
        }
        if (isset($data['message'])) {
            $body['message'] = $data['message'];
        } elseif (isset($inner['message'])) {
            $body['message'] = $inner['message'];
        }
        if (isset($data['bypassed'])) {
            $body['bypassed'] = (bool)$data['bypassed'];
        } elseif (isset($inner['bypassed'])) {
            $body['bypassed'] = (bool)$inner['bypassed'];
        }
        if (isset($data['redirect'])) {
            $body['redirect'] = (string)$data['redirect'];
        } elseif (isset($inner['redirect'])) {
            $body['redirect'] = (string)$inner['redirect'];
        }
        if (isset($data['status'])) {
            $body['status'] = $data['status'];
        } elseif (isset($inner['status'])) {
            $body['status'] = $inner['status'];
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
