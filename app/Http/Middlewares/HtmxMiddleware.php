<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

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
        $isHtmx = strtolower($request->getHeaderLine('HX-Request')) === 'true';
        $isHistoryRestore = strtolower($request->getHeaderLine('HX-History-Restore-Request')) === 'true';
        $isBoosted = strtolower($request->getHeaderLine('HX-Boosted')) === 'true' || $isHistoryRestore;
        $response = $handler->handle(
            $request->withAttribute('is_htmx', $isHtmx)
                    ->withAttribute('is_boosted', $isBoosted)
                    ->withAttribute('is_history_restore', $isHistoryRestore)
        );
        $pushUrl = $request->getAttribute('htmx_push_url');

        if ($isHtmx && is_string($pushUrl) && $pushUrl !== '') {
            $response = $response->withHeader('HX-Push-Url', $pushUrl);
        }

        if ($isHtmx) {
            $resolver = $this->themeResolver ?? (
                function_exists('app') && app()->has(ThemeResolutionService::class)
                    ? app(ThemeResolutionService::class)
                    : null
            );
            if ($resolver !== null) {
                $tenantId = (string)($request->getAttribute('tenant_id') ?? ($_SESSION['tenant_id'] ?? 'default'));
                $context = $resolver->resolveLayoutContext($tenantId);
                $response = $response->withHeader('X-Layout-Version', (string)$context->version);
            }
        }

        if (!$response->hasHeader('X-View-Kind')) {
            if ($isBoosted) {
                $response = $response->withHeader('X-View-Kind', 'page');
            } elseif ($isHtmx) {
                $response = $response->withHeader('X-View-Kind', 'fragment');
            }
        }

        return $response;
    }
}
