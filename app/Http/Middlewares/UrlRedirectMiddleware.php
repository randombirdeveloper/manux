<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Domain\Repositories\UrlRedirectRepositoryInterface;
use App\Http\Psr7Response;
use App\Infrastructure\Persistence\DatabaseUrlRedirectRepository;
use App\Tenancy\TenantContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class UrlRedirectMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ?UrlRedirectRepositoryInterface $repository = null
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $uri = $request->getUri();
        $path = $uri->getPath();

        if ($path === '' || $path === '/' || str_starts_with($path, '/api/') || str_starts_with($path, '/assets/')) {
            return $handler->handle($request);
        }

        $tenantId = TenantContext::getTenantId();
        $repo = $this->getRepository();

        if ($repo !== null) {
            $redirect = $repo->findBySourcePath($tenantId, $path);
            if ($redirect !== null) {
                $targetPath = (string)$redirect['target_path'];
                $statusCode = (int)($redirect['status_code'] ?? 301);
                $repo->incrementHits((int)$redirect['id']);

                $queryString = $uri->getQuery();
                if ($queryString !== '' && !str_contains($targetPath, '?')) {
                    $targetPath .= '?' . $queryString;
                }

                return new Psr7Response($statusCode, ['Location' => $targetPath]);
            }
        }

        return $handler->handle($request);
    }

    private function getRepository(): ?UrlRedirectRepositoryInterface
    {
        if ($this->repository !== null) {
            return $this->repository;
        }

        if (function_exists('app') && app()->has(UrlRedirectRepositoryInterface::class)) {
            return app(UrlRedirectRepositoryInterface::class);
        }

        return new DatabaseUrlRedirectRepository();
    }
}
