<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Seo\SeoContextFactory;
use App\View\TemplateEngine;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SeoContextMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ?SeoContextFactory $seoContextFactory = null
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            return $handler->handle($request);
        }

        $factory = $this->seoContextFactory ?? (
            function_exists('app') && app()->has(SeoContextFactory::class)
                ? app(SeoContextFactory::class)
                : new SeoContextFactory()
        );

        $routeName = (string)($request->getAttribute('route_name') ?? '');
        $path = $request->getUri()->getPath();
        $queryParams = $request->getQueryParams();
        $page = isset($queryParams['page']) && is_numeric($queryParams['page']) ? max(1, (int)$queryParams['page']) : 1;
        $locale = (string)($request->getAttribute('locale') ?? (function_exists('app_locale') ? app_locale() : 'tr'));
        $tenantId = $request->getAttribute('tenant_id');
        $tenantIdInt = is_numeric($tenantId) ? (int)$tenantId : null;

        $effectiveRouteName = $routeName !== '' ? $routeName : 'forum.index';

        $seoContext = $factory->createContext(
            $effectiveRouteName,
            null,
            $queryParams,
            $page,
            $locale,
            $tenantIdInt,
            null,
            'public',
            $path
        );

        $seoMetadata = $factory->createAndResolve(
            $effectiveRouteName,
            null,
            $queryParams,
            $page,
            $locale,
            $tenantIdInt,
            null,
            'public',
            $path
        );

        $request = $request
            ->withAttribute('seo_context', $seoContext)
            ->withAttribute('seo_metadata', $seoMetadata);

        TemplateEngine::share('__seoContext', $seoContext);
        TemplateEngine::share('__seoMetadata', $seoMetadata);

        return $handler->handle($request);
    }
}
