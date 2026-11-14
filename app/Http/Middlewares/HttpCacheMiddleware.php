<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\HttpHeader;
use App\Http\Headers\VaryHeader;
use App\Http\Htmx\HtmxRequestContext;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class HttpCacheMiddleware implements MiddlewareInterface
{
    private const HASHED_ASSET_PATTERN = '/\.[a-f0-9]{8,}\.(js|css|woff2?|png|jpe?g|webp|avif|svg)$/i';

    public function __construct(
        private readonly int $maxAge = 60,
        private readonly int $staleWhileRevalidate = 300
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        $isSafeMethod = in_array($method, ['GET', 'HEAD'], true);

        $response = $handler->handle($request);

        if (!$isSafeMethod) {
            return $response;
        }

        $statusCode = $response->getStatusCode();
        if ($statusCode !== 200) {
            return $response;
        }

        $path = $request->getUri()->getPath();

        if ($this->isHashedAsset($path)) {
            return $this->applyImmutableCache($response);
        }

        $isAuthenticated = $this->isAuthenticated($request);

        if ($this->isPersonalizedOrSensitive($request, $response)) {
            return $this->markPrivateNoStore($response);
        }

        if (HtmxRequestContext::fromRequest($request)->isHtmx && $isAuthenticated) {
            return $this->markPrivateNoCache($response);
        }

        $bodyContent = (string)$response->getBody();
        if ($bodyContent === '') {
            return $response;
        }

        $etag = '"' . md5($bodyContent) . '"';
        $clientEtag = trim($request->getHeaderLine('If-None-Match'));

        $cacheControl = "public, max-age={$this->maxAge}, stale-while-revalidate={$this->staleWhileRevalidate}";
        $varyNames = $this->varyNames($isAuthenticated);

        if ($clientEtag !== '' && $this->matchesIfNoneMatch($clientEtag, $etag)) {
            return VaryHeader::merge(new Psr7Response(304, [
                HttpHeader::ETag->value => $etag,
                HttpHeader::CacheControl->value => $cacheControl,
            ], ''), ...$varyNames);
        }

        $response = VaryHeader::merge($response->withHeader(HttpHeader::ETag->value, $etag), ...$varyNames);

        if (!$response->hasHeader(HttpHeader::CacheControl->value)) {
            $response = $response->withHeader(HttpHeader::CacheControl->value, $cacheControl);
        }

        return $response;
    }

    private function varyNames(bool $isAuthenticated): array
    {
        $names = [
            HttpHeader::AcceptEncoding,
            HttpHeader::AcceptLanguage,
            HttpHeader::Accept,
            ...HtmxHeader::varying(),
            HttpHeader::XRequestedWith,
            HttpHeader::Cookie,
            HttpHeader::TenantId,
        ];

        return $isAuthenticated ? [HttpHeader::Authorization, ...$names] : $names;
    }

    private function isHashedAsset(string $path): bool
    {
        return (bool)preg_match(self::HASHED_ASSET_PATTERN, $path);
    }

    private function applyImmutableCache(ResponseInterface $response): ResponseInterface
    {
        return $response
            ->withHeader(HttpHeader::CacheControl->value, 'public, max-age=31536000, immutable')
            ->withHeader(HttpHeader::Vary->value, HttpHeader::AcceptEncoding->value);
    }

    private function isPersonalizedOrSensitive(ServerRequestInterface $request, ResponseInterface $response): bool
    {
        if ($response->hasHeader('Set-Cookie')) {
            return true;
        }

        $existingCacheControl = strtolower($response->getHeaderLine(HttpHeader::CacheControl->value));
        if (str_contains($existingCacheControl, 'private') || str_contains($existingCacheControl, 'no-store')) {
            return true;
        }

        if ($request->getAttribute('debug_toolbar_active', false) === true) {
            return true;
        }

        if ($response->hasHeader('X-Debug-Toolbar')) {
            return true;
        }

        if ($this->isAuthenticated($request)) {
            return true;
        }

        $routeName = (string)($request->getAttribute('route_name') ?? '');
        if ($routeName !== '') {
            $sensitiveRoutePrefixes = ['admin.', 'messages.', 'conversations.', 'notifications.', 'user.settings.', 'auth.', 'discovery.', 'api.v1.get.feed.'];
            foreach ($sensitiveRoutePrefixes as $sp) {
                if (str_starts_with($routeName, $sp) || $routeName === rtrim($sp, '.')) {
                    return true;
                }
            }
        }

        $path = '/' . trim($request->getUri()->getPath(), '/');
        $adminDir = function_exists('admin_dir') ? admin_dir() : (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        $adminBases = ['/' . trim($adminDir, '/')];
        if (function_exists('__')) {
            $supportedLocales = supported_locales();
            foreach ($supportedLocales as $loc) {
                $transAdmin = __('routes.admin_prefix', [], $loc);
                if ($transAdmin !== '' && $transAdmin !== 'routes.admin_prefix' && !str_starts_with($transAdmin, 'routes.')) {
                    $adminBases[] = '/' . trim($transAdmin, '/');
                }
            }
        }
        foreach (array_unique($adminBases) as $ab) {
            if ($path === $ab || str_starts_with($path, $ab . '/')) {
                return true;
            }
        }

        $sensitiveRouteNames = [
            'notifications.index',
            'conversations.index',
            'conversations.show',
            'messages.index',
            'user.sessions.index',
            'login',
            'register',
            'logout',
        ];
        $sensitivePaths = [];
        if (class_exists(\App\Core\Routing\RouteCatalog::class)) {
            $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
            foreach ($sensitiveRouteNames as $name) {
                if ($catalog->has($name)) {
                    $def = $catalog->get($name);
                    if ($def !== null) {
                        foreach ($catalog->getPathResolver()->resolveRegistrationPaths($def) as $rp) {
                            $sensitivePaths[] = '/' . trim($rp, '/');
                        }
                    }
                }
            }
        }
        foreach (array_unique($sensitivePaths) as $sp) {
            if ($path === $sp || str_starts_with($path, $sp . '/')) {
                return true;
            }
        }

        $queryParams = $request->getQueryParams();
        if (isset($queryParams['token']) || isset($queryParams['signature']) || isset($queryParams['csrf'])) {
            return true;
        }

        return false;
    }

    private function isAuthenticated(ServerRequestInterface $request): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
            return true;
        }

        $authUserId = $request->getAttribute('user_id') ?? $request->getAttribute('auth_user_id');
        if ($authUserId !== null && (int)$authUserId > 0) {
            return true;
        }

        if ($request->getAttribute('user') !== null) {
            return true;
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if (!empty($authHeader) && (str_starts_with($authHeader, 'Bearer ') || str_starts_with($authHeader, 'Basic '))) {
            return true;
        }

        return false;
    }

    private function markPrivateNoStore(ResponseInterface $response): ResponseInterface
    {
        $response = VaryHeader::merge($response, ...$this->varyNames(true));
        $current = $response->getHeaderLine(HttpHeader::CacheControl->value);
        if ($current === '' || !str_contains(strtolower($current), 'no-store')) {
            return $response->withHeader(HttpHeader::CacheControl->value, 'private, no-cache, no-store, must-revalidate');
        }

        return $response;
    }

    private function markPrivateNoCache(ResponseInterface $response): ResponseInterface
    {
        $response = VaryHeader::merge($response, ...$this->varyNames(true));
        return $response->withHeader(HttpHeader::CacheControl->value, 'private, no-cache, must-revalidate');
    }

    private function matchesIfNoneMatch(string $ifNoneMatchHeader, string $etag): bool
    {
        $raw = trim($ifNoneMatchHeader);
        if ($raw === '') {
            return false;
        }

        if ($raw === '*') {
            return true;
        }

        $canonicalEtag = trim($etag, '"');
        $clientTags = array_map('trim', explode(',', $raw));

        foreach ($clientTags as $clientTag) {
            $tag = preg_replace('/^W\//', '', $clientTag) ?? $clientTag;
            $unquoted = trim($tag, '"');
            if ($unquoted === $canonicalEtag) {
                return true;
            }
        }

        return false;
    }
}
