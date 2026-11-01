<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Routing\Contracts\RouteLocalizationPolicyInterface;
use App\Core\Routing\Contracts\RouteLocalizationPolicyProviderInterface;
use App\Core\Routing\Contracts\RouteParameterTransformerInterface;
use Throwable;

final class LocalizedPathResolver
{
    private array $supportedLocales;
    private ?RouteLocalizationPolicyInterface $policy = null;
    private ?RouteLocalizationPolicyProviderInterface $policyRepository = null;
    private ?RouteParameterTransformerInterface $parameterTransformer = null;

    public function __construct(
        array $supportedLocales = [],
        ?RouteLocalizationPolicyInterface $policy = null,
        ?RouteLocalizationPolicyProviderInterface $policyRepository = null,
        ?RouteParameterTransformerInterface $parameterTransformer = null
    ) {
        if (empty($supportedLocales)) {
            $supportedLocales = supported_locales();
        }

        $this->supportedLocales = $supportedLocales;
        $this->policy = $policy;
        $this->policyRepository = $policyRepository;
        $this->parameterTransformer = $parameterTransformer;
    }

    public function setPolicy(?RouteLocalizationPolicyInterface $policy): void
    {
        $this->policy = $policy;
    }

    public function getPolicy(): ?RouteLocalizationPolicyInterface
    {
        if ($this->policy !== null) {
            return $this->policy;
        }

        if ($this->policyRepository !== null) {
            try {
                $tenant = $this->resolveCurrentTenantId();
                $found = $this->policyRepository->findByTenantId($tenant);
                if ($found !== null) {
                    $this->policy = $found;
                    return $this->policy;
                }
            } catch (Throwable $e) {
                $container = \App\Core\Container::getInstance();
                if ($container !== null && $container->has(\Psr\Log\LoggerInterface::class)) {
                    $container->get(\Psr\Log\LoggerInterface::class)->debug($e->getMessage());
                }
                return null;
            }
        }

        return null;
    }

    private static array $registrationPathsCache = [];

    public function resolveRegistrationPaths(RouteDefinition $route): array
    {
        if ($route->getScope() === RouteScope::API || $route->getPolicyType() === RouteDefinition::POLICY_STABLE_MACHINE) {
            $path = $route->getPath() ?? '';
            return $path !== '' ? [$path] : [];
        }

        $prefixHref = (string)($route->getPrefixHref() ?? '');
        $childHref = (string)($route->getHref() ?? '');
        $fallbackPrefixSlug = (string)($route->getPrefixSlug() ?? '');
        $fallbackChildSlug = (string)($route->getSlug() ?? '');
        $ver = \App\Core\I18n\TranslationSourceRegistry::getDefaultInstance()->getVersion();
        $cacheKey = $ver . '|' . $route->getPolicyType() . '|' . implode(',', $this->supportedLocales)
            . '|' . $prefixHref . '|' . $childHref . '|' . $fallbackPrefixSlug . '|' . $fallbackChildSlug;
        if (isset(self::$registrationPathsCache[$cacheKey])) {
            return self::$registrationPathsCache[$cacheKey];
        }

        $paths = [];
        $basePaths = [];

        foreach ($this->supportedLocales as $locale) {
            $prefix = $prefixHref !== '' ? __($prefixHref, [], $locale) : '';
            if ($prefix === $prefixHref || str_starts_with($prefix, 'routes.')) {
                $prefix = $fallbackPrefixSlug;
            }

            $child = $childHref !== '' ? __($childHref, [], $locale) : '';
            if ($child === $childHref || str_starts_with($child, 'routes.')) {
                $child = $fallbackChildSlug;
            }

            $fullPath = '/' . trim(trim($prefix, '/') . '/' . trim($child, '/'), '/');
            if ($fullPath === '//') {
                $fullPath = '/';
            }

            $basePaths[$fullPath] = true;
            $paths[$fullPath] = true;
        }

        if ($fallbackChildSlug !== '') {
            $fallbackPath = '/' . trim(trim($fallbackPrefixSlug, '/') . '/' . trim($fallbackChildSlug, '/'), '/');
            if ($fallbackPath !== '//') {
                $basePaths[$fallbackPath] = true;
                $paths[$fallbackPath] = true;
            }
        }

        if ($route->getPolicyType() === RouteDefinition::POLICY_LOCALIZED_PUBLIC) {
            foreach (array_keys($basePaths) as $basePath) {
                foreach ($this->supportedLocales as $lang) {
                    if ($basePath === '/') {
                        $paths['/' . $lang] = true;
                        $paths['/' . $lang . '/'] = true;
                    } else {
                        $paths['/' . $lang . $basePath] = true;
                    }
                }
            }
        }

        return self::$registrationPathsCache[$cacheKey] = array_keys($paths);
    }

    private array $basePathCache = [];

    public function resolveUrl(RouteDefinition $route, array $params = [], ?string $locale = null): string
    {
        if ($route->getScope() === RouteScope::API || $route->getPolicyType() === RouteDefinition::POLICY_STABLE_MACHINE) {
            $pathTemplate = $route->getPath() ?? '';
            foreach ($params as $key => $val) {
                $pathTemplate = (string)preg_replace('/\{' . preg_quote((string)$key, '/') . '(?::[^}]+)?\}/', rawurlencode((string)$val), $pathTemplate);
            }
            return site_url($pathTemplate);
        }

        if ($locale === null) {
            $locale = function_exists('current_locale') ? current_locale() : 'tr';
        }

        $policy = $this->getPolicy();

        $wordLocale = $locale;
        if ($policy !== null && !$policy->isLegacyUrl()) {
            $urlMode = $policy->getUrlMode();
            if ($urlMode === 'fixed') {
                $wordLocale = $policy->getUrlFixedLocale();
            }
        }

        $routeCacheKey = $route->getName() . ':' . $wordLocale . ':' . (string)($route->getPrefixHref() ?? '') . ':' . (string)($route->getHref() ?? '');
        if (isset($this->basePathCache[$routeCacheKey])) {
            $pathTemplate = $this->basePathCache[$routeCacheKey];
        } else {
            $prefixHref = (string)($route->getPrefixHref() ?? '');
            $childHref = (string)($route->getHref() ?? '');
            $fallbackPrefixSlug = (string)($route->getPrefixSlug() ?? '');
            $fallbackChildSlug = (string)($route->getSlug() ?? '');

            $prefix = $prefixHref !== '' ? __($prefixHref, [], $wordLocale) : '';
            if ($prefix === $prefixHref || str_starts_with($prefix, 'routes.')) {
                $prefix = $fallbackPrefixSlug;
            }

            $child = $childHref !== '' ? __($childHref, [], $wordLocale) : '';
            if ($child === $childHref || str_starts_with($child, 'routes.')) {
                $child = $fallbackChildSlug;
            }

            $pathTemplate = '/' . trim(trim($prefix, '/') . '/' . trim($child, '/'), '/');
            if ($pathTemplate === '//') {
                $pathTemplate = '/';
            }
            if ($route->getName() !== '') {
                $this->basePathCache[$routeCacheKey] = $pathTemplate;
            }
        }

        if ($params !== []) {
            foreach ($params as $key => $val) {
                $pathTemplate = (string)preg_replace('/\{' . preg_quote((string)$key, '/') . '(?::[^}]+)?\}/', rawurlencode((string)$val), $pathTemplate);
            }

            $container = \App\Core\Container::getInstance();
            $transformer = $this->parameterTransformer ?? ($container !== null && $container->has(RouteParameterTransformerInterface::class) ? $container->get(RouteParameterTransformerInterface::class) : null);
            if ($transformer !== null) {
                $pathTemplate = $transformer->transform($pathTemplate, $params);
            }

            if (str_contains($pathTemplate, '{slug}') && isset($params['id'])) {
                $pathTemplate = str_replace('{slug}', rawurlencode((string)$params['id']), $pathTemplate);
            }
            if (str_contains($pathTemplate, '{id}') && isset($params['slug'])) {
                $pathTemplate = str_replace('{id}', rawurlencode((string)$params['slug']), $pathTemplate);
            }
        }

        $langQueryToAppend = null;

        if ($policy !== null && !$policy->isLegacyUrl() && $route->getPolicyType() === RouteDefinition::POLICY_LOCALIZED_PUBLIC) {
            $prefixMode = $policy->getUrlPrefixMode();
            $defaultLocale = $policy->getUrlDefaultLocale();

            if ($prefixMode === 'all') {
                $langPrefix = '/' . $locale;
                $pathTemplate = $pathTemplate === '/' ? $langPrefix : $langPrefix . $pathTemplate;
            } elseif ($prefixMode === 'except_default') {
                if ($locale !== $defaultLocale) {
                    $langPrefix = '/' . $locale;
                    $pathTemplate = $pathTemplate === '/' ? $langPrefix : $langPrefix . $pathTemplate;
                }
            } elseif ($prefixMode === 'none') {
                if ($locale !== $defaultLocale) {
                    $langQueryToAppend = $locale;
                }
            }
        }

        $url = site_url($pathTemplate);

        if ($langQueryToAppend !== null) {
            $separator = str_contains($url, '?') ? '&' : '?';
            $url .= "{$separator}lang=" . rawurlencode($langQueryToAppend);
        }

        return $url;
    }

    private function resolveCurrentTenantId(): string
    {
        $container = \App\Core\Container::getInstance();
        if ($container !== null && $container->has('tenant_id')) {
            return (string)$container->get('tenant_id');
        }

        return 'default';
    }
}
