<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Enums\SystemCapability;
use App\Security\PermissionRegistry;
use BackedEnum;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RoutePermissionMiddleware implements MiddlewareInterface
{
    private string $permission;

    public function __construct(PermissionKeyInterface|SystemCapability|BackedEnum|string $permission)
    {
        $this->permission = class_exists(PermissionRegistry::class)
            ? PermissionRegistry::getInstance()->normalize($permission)
            : ($permission instanceof PermissionKeyInterface ? $permission->key() : ($permission instanceof BackedEnum ? (string)$permission->value : (string)$permission));
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        return $handler->handle($request->withAttribute('permission', $this->permission));
    }
}
