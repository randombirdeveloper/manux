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
        $existingTenantAttr = $request->getAttribute('tenant_id');
        if (is_string($existingTenantAttr) && $existingTenantAttr !== '') {
            $tenant = $this->resolver->normalize($existingTenantAttr);
        } else {
            $tenant = $request instanceof Psr7Request ? $this->resolver->resolve($request) : 'default';
        }
        $claims = (array)$request->getAttribute('auth_claims', []);

        if ($request instanceof Psr7Request) {
            $hostTenant = $this->resolver->resolveHostTenant($request);
            if (is_string($claims['tenant_id'] ?? null) && $claims['tenant_id'] !== '') {
                $claimedTenant = $this->resolver->normalize($claims['tenant_id']);
                if ($hostTenant !== 'default' && $hostTenant !== $claimedTenant) {
                    return new \App\Http\Psr7Response(
                        403,
                        ['Content-Type' => 'application/json'],
                        json_encode([
                            'success' => false,
                            'error' => 'tenant_context_mismatch',
                            'message' => 'Requested tenant does not match authorized credentials.',
                        ]) ?: ''
                    );
                }
                $tenant = $claimedTenant;
            }
        }

        \App\Tenancy\TenantContext::setCurrentTenant($tenant);

        if (function_exists('app')) {
            app()->instance('tenant_id', $tenant);
        }

        return $handler->handle($request->withAttribute('tenant_id', $tenant));
    }
}
