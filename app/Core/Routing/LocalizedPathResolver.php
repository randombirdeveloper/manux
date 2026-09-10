<?php

declare(strict_types=1);

namespace App\Core\Routing;

final class LocalizedPathResolver
{
    private array $supportedLocales;

    public function __construct(array $supportedLocales = ['en', 'tr', 'de'])
    {
        $this->supportedLocales = $supportedLocales;
    }

    public function resolveRegistrationPaths(RouteDefinition $route): array
    {
        if ($route->getScope() === RouteScope::API) {
            $path = $route->getPath() ?? '';
            return $path !== '' ? [$path] : [];
        }

        $prefixHref = (string)($route->getPrefixHref() ?? '');
        $childHref = (string)($route->getHref() ?? '');
        $fallbackPrefixSlug = (string)($route->getPrefixSlug() ?? '');
        $fallbackChildSlug = (string)($route->getSlug() ?? '');

        $paths = [];
        foreach ($this->supportedLocales as $locale) {
            $prefix = $prefixHref !== '' ? __($prefixHref, [], $locale) : '';
            if ($prefix === $prefixHref) {
                $prefix = $fallbackPrefixSlug;
            }

            $child = $childHref !== '' ? __($childHref, [], $locale) : '';
            if ($child === $childHref) {
                $child = $fallbackChildSlug;
            }

            $fullPath = '/' . trim(trim($prefix, '/') . '/' . trim($child, '/'), '/');
            if ($fullPath === '//') {
                $fullPath = '/';
            }

            $paths[$fullPath] = true;
        }

        if ($fallbackChildSlug !== '') {
            $fallbackPath = '/' . trim(trim($fallbackPrefixSlug, '/') . '/' . trim($fallbackChildSlug, '/'), '/');
            if ($fallbackPath !== '//') {
                $paths[$fallbackPath] = true;
            }
        }

        return array_keys($paths);
    }

    public function resolveUrl(RouteDefinition $route, array $params = [], ?string $locale = null): string
    {
        if ($route->getScope() === RouteScope::API) {
            $pathTemplate = $route->getPath() ?? '';
            foreach ($params as $key => $val) {
                $pathTemplate = (string)preg_replace('/\{' . preg_quote((string)$key, '/') . '(?::[^}]+)?\}/', rawurlencode((string)$val), $pathTemplate);
            }
            return site_url($pathTemplate);
        }

        if ($locale === null) {
            $locale = function_exists('current_locale') ? current_locale() : 'en';
        }

        $prefixHref = (string)($route->getPrefixHref() ?? '');
        $childHref = (string)($route->getHref() ?? '');
        $fallbackPrefixSlug = (string)($route->getPrefixSlug() ?? '');
        $fallbackChildSlug = (string)($route->getSlug() ?? '');

        $prefix = $prefixHref !== '' ? __($prefixHref, [], $locale) : '';
        if ($prefix === $prefixHref || str_starts_with($prefix, 'routes.')) {
            $prefix = $fallbackPrefixSlug;
        }

        $child = $childHref !== '' ? __($childHref, [], $locale) : '';
        if ($child === $childHref || str_starts_with($child, 'routes.')) {
            $child = $fallbackChildSlug;
        }

        $pathTemplate = '/' . trim(trim($prefix, '/') . '/' . trim($child, '/'), '/');
        if ($pathTemplate === '//') {
            $pathTemplate = '/';
        }

        foreach ($params as $key => $val) {
            $pathTemplate = (string)preg_replace('/\{' . preg_quote((string)$key, '/') . '(?::[^}]+)?\}/', rawurlencode((string)$val), $pathTemplate);
        }

        if (str_contains($pathTemplate, '{slug}') && isset($params['id'])) {
            $pathTemplate = str_replace('{slug}', rawurlencode((string)$params['id']), $pathTemplate);
        }
        if (str_contains($pathTemplate, '{id}') && isset($params['slug'])) {
            $pathTemplate = str_replace('{id}', rawurlencode((string)$params['slug']), $pathTemplate);
        }

        return site_url($pathTemplate);
    }
}
