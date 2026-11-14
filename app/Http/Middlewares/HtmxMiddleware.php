<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Cache\CacheKeyRegistry;
use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\HttpHeader;
use App\Http\Headers\VaryHeader;
use App\Http\Htmx\HtmxRequestContext;
use App\Services\ThemeResolutionService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class HtmxMiddleware implements MiddlewareInterface
{
    private ?ThemeResolutionService $themeResolver;

    public function __construct(?ThemeResolutionService $themeResolver = null)
    {
        $this->themeResolver = $themeResolver;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $context = HtmxRequestContext::fromHeaders($request);
        $response = $handler->handle($request->withAttribute(HtmxRequestContext::ATTRIBUTE, $context));
        $response = VaryHeader::merge($response, ...HtmxHeader::varying());

        if ($context->isHtmx) {
            $response = $this->withLayoutVersion($request, $response);
        }

        return $this->withViewKind($response, $context);
    }

    private function withLayoutVersion(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $resolver = $this->resolveThemeResolver();
        if ($resolver === null) {
            return $response;
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? CacheKeyRegistry::DEFAULT_TENANT);
        $context = $resolver->resolveLayoutContext($tenantId);

        return $response->withHeader(HttpHeader::LayoutVersion->value, (string)$context->version);
    }

    private function withViewKind(ResponseInterface $response, HtmxRequestContext $context): ResponseInterface
    {
        $viewKind = $context->viewKind();
        if ($viewKind === null || $response->hasHeader(HttpHeader::ViewKind->value)) {
            return $response;
        }

        return $response->withHeader(HttpHeader::ViewKind->value, $viewKind->value);
    }

    private function resolveThemeResolver(): ?ThemeResolutionService
    {
        if ($this->themeResolver !== null) {
            return $this->themeResolver;
        }

        if (function_exists('app') && app()->has(ThemeResolutionService::class)) {
            return app(ThemeResolutionService::class);
        }

        return null;
    }
}
