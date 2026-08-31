<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Http\Psr7Request;
use App\Tenancy\TenantResolver;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class TenantContextMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly TenantResolver $resolver = new TenantResolver())
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $tenant = $request instanceof Psr7Request ? $this->resolver->resolve($request) : 'default';
        $claims = (array)$request->getAttribute('auth_claims', []);
        if (is_string($claims['tenant_id'] ?? null) && $claims['tenant_id'] !== '') {
            $claimRequest = $request instanceof Psr7Request
                ? $request->withHeader('X-Tenant-ID', $claims['tenant_id'])
                : $request;
            $tenant = $claimRequest instanceof Psr7Request ? $this->resolver->resolve($claimRequest) : $tenant;
        }

        return $handler->handle($request->withAttribute('tenant_id', $tenant));
    }
}
