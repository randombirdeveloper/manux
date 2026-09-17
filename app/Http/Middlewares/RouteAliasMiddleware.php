<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Container;
use App\Http\Psr7Response;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class RouteAliasMiddleware implements MiddlewareInterface
{
    private ?LocalizationPolicyRepositoryInterface $repository;

    public function __construct(?LocalizationPolicyRepositoryInterface $repository = null)
    {
        $this->repository = $repository;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $uri = $request->getUri()->getPath();
        if (empty($uri)) {
            $uri = '/';
        }

        $adminBasePath = '/' . (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        if (
            str_starts_with($uri, '/api/') ||
            str_starts_with($uri, '/assets/') ||
            str_starts_with($uri, '/uploads/') ||
            str_starts_with($uri, $adminBasePath)
        ) {
            return $handler->handle($request);
        }

        $queryParams = $request->getQueryParams();
        if (isset($queryParams['signature']) || isset($queryParams['token']) || isset($queryParams['sig'])) {
            return $handler->handle($request);
        }

        $container = Container::getInstance();
        $tenantId = $container->has('tenant_id') ? (string)$container->get('tenant_id') : 'default';

        $repo = $this->repository;
        if ($repo === null && $container->has(LocalizationPolicyRepositoryInterface::class)) {
            $repo = $container->get(LocalizationPolicyRepositoryInterface::class);
        }

        if ($repo === null) {
            return $handler->handle($request);
        }

        $policy = $repo->findByTenantId($tenantId);
        if ($policy === null || $policy->url_behavior_version !== 'managed') {
            return $handler->handle($request);
        }

        $aliases = $repo->findAliases($tenantId);
        if (empty($aliases)) {
            return $handler->handle($request);
        }

        $method = strtoupper($request->getMethod());

        foreach ($aliases as $alias) {
            if (!$alias->is_active) {
                continue;
            }

            $pattern = preg_replace_callback('/\{([a-zA-Z0-9_]+)(?::([^}]+))?\}/', function ($matches) {
                $param = $matches[1];
                $regex = $matches[2] ?? '[^/]+';
                return '(?P<' . $param . '>' . $regex . ')';
            }, $alias->source_path_pattern);

            $regex = '#^' . $pattern . '$#';

            if (preg_match($regex, $uri, $matches)) {
                $params = [];
                foreach ($matches as $key => $val) {
                    if (is_string($key)) {
                        $params[$key] = $val;
                    }
                }

                $targetLocale = !empty($alias->source_locale) ? $alias->source_locale : null;
                if ($method === 'GET' || $method === 'HEAD') {
                    if (function_exists('route')) {
                        try {
                            $targetUrl = route($alias->target_route_name, $params, $targetLocale);
                            $parsedPath = parse_url($targetUrl, PHP_URL_PATH);
                            $targetPath = is_string($parsedPath) ? $parsedPath : $targetUrl;

                            if (rtrim($targetPath, '/') === rtrim($uri, '/')) {
                                return $handler->handle($request);
                            }

                            $targetQuery = parse_url($targetUrl, PHP_URL_QUERY);
                            $incomingQuery = $request->getUri()->getQuery();

                            $finalUrl = $targetUrl;
                            if (!empty($incomingQuery)) {
                                $separator = ($targetQuery !== null && $targetQuery !== '') ? '&' : '?';
                                $finalUrl .= $separator . $incomingQuery;
                            }

                            return new Psr7Response(301, [
                                'Location' => $finalUrl,
                                'Cache-Control' => 'public, max-age=86400',
                            ]);
                        } catch (\Throwable) {
                            return $handler->handle($request);
                        }
                    }
                } else {
                    if (function_exists('route')) {
                        try {
                            $targetUrl = route($alias->target_route_name, $params);
                            $targetPath = parse_url($targetUrl, PHP_URL_PATH);
                            if ($targetPath) {
                                $request = $request->withUri($request->getUri()->withPath($targetPath));
                            }
                        } catch (\Throwable) {
                            return $handler->handle($request);
                        }
                    }
                }

                break;
            }
        }

        return $handler->handle($request);
    }
}
