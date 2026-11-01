<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\RouteContribution;

final class DeclarativeRouteMapper
{
    private static array $fileRoutesCache = [];

    public function loadRoutes(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $resources = $manifest->getResources();
        $routes = [];

        foreach ($resources->getRoutes() as $entry) {
            if ($entry instanceof RouteContribution) {
                $routes[] = $entry->withOwner($owner);
                continue;
            }

            if (!is_array($entry) || ($entry['registration'] ?? 'declarative') !== 'declarative') {
                continue;
            }

            $path = (string)($entry['path'] ?? '');
            $scopeStr = (string)($entry['scope'] ?? 'web');
            if ($path === '') {
                continue;
            }

            $fullPath = $manifest->getBasePath() !== ''
                ? rtrim($manifest->getBasePath(), '/') . '/' . ltrim($path, '/')
                : $path;

            $mtime = @filemtime($fullPath);
            if ($mtime === false) {
                $mapped = $this->mapArrayToRouteContribution($entry, $owner);
                if ($mapped !== null) {
                    $routes[] = $mapped;
                }
                continue;
            }

            $cacheKey = $owner . '|' . $scopeStr . '|' . $fullPath . '|' . $mtime;
            if (isset(self::$fileRoutesCache[$cacheKey])) {
                foreach (self::$fileRoutesCache[$cacheKey] as $cachedRoute) {
                    $routes[] = $cachedRoute;
                }
                continue;
            }

            $loaded = (static function (string $file): mixed {
                return require $file;
            })($fullPath);

            if (!is_array($loaded)) {
                self::$fileRoutesCache[$cacheKey] = [];
                continue;
            }

            $fileRoutes = [];
            foreach ($loaded as $item) {
                if ($item instanceof RouteContribution) {
                    $mappedRoute = $item->withOwner($owner);
                    $fileRoutes[] = $mappedRoute;
                    $routes[] = $mappedRoute;
                } elseif (is_object($item) && method_exists($item, 'getMethods')) {
                    $mappedRoute = $this->mapObjectToRouteContribution($item, $owner, $scopeStr);
                    $fileRoutes[] = $mappedRoute;
                    $routes[] = $mappedRoute;
                } elseif (is_array($item)) {
                    $mapped = $this->mapArrayToRouteContribution($item, $owner);
                    if ($mapped !== null) {
                        $fileRoutes[] = $mapped;
                        $routes[] = $mapped;
                    }
                }
            }
            self::$fileRoutesCache[$cacheKey] = $fileRoutes;
        }

        return $routes;
    }

    private function mapObjectToRouteContribution(object $def, string $owner, string $defaultScope): RouteContribution
    {
        $scopeVal = method_exists($def, 'getScope') ? $def->getScope() : $defaultScope;
        $scope = is_object($scopeVal) && property_exists($scopeVal, 'value') ? (string)$scopeVal->value : (string)$scopeVal;
        $path = '';
        if (method_exists($def, 'getPath') && is_string($def->getPath())) {
            $path = $def->getPath();
        } elseif (method_exists($def, 'getHref') && is_string($def->getHref())) {
            $path = $def->getHref();
        } elseif (method_exists($def, 'getSlug') && is_string($def->getSlug())) {
            $path = $def->getSlug();
        }

        $isAuth = method_exists($def, 'isAuthenticated') ? (bool)$def->isAuthenticated() : false;
        $auth = $isAuth ? ($scope === 'api' ? 'bearer' : 'session') : 'public';
        $csrf = $scope === 'api' ? 'disabled' : 'enabled';
        $methods = method_exists($def, 'getMethods') ? (array)$def->getMethods() : ['GET'];
        $callback = method_exists($def, 'getCallback') ? $def->getCallback() : null;
        $name = method_exists($def, 'getName') ? (string)$def->getName() : '';
        $middlewares = method_exists($def, 'getMiddlewares') ? (array)$def->getMiddlewares() : [];
        $permission = method_exists($def, 'getPermission') ? $def->getPermission() : null;
        $responses = method_exists($def, 'getResponses') ? (array)$def->getResponses() : [];

        $attributes = [
            'href' => method_exists($def, 'getHref') ? $def->getHref() : null,
            'prefix_href' => method_exists($def, 'getPrefixHref') ? $def->getPrefixHref() : null,
            'slug' => method_exists($def, 'getSlug') ? $def->getSlug() : null,
            'prefix_slug' => method_exists($def, 'getPrefixSlug') ? $def->getPrefixSlug() : null,
            'policy_type' => method_exists($def, 'getPolicyType') ? $def->getPolicyType() : null,
            'plugin' => method_exists($def, 'getPlugin') ? ($def->getPlugin() ?? $owner) : $owner,
        ];

        return new RouteContribution(
            $owner,
            $name !== '' ? $name : ($owner . ':' . md5($path)),
            $methods,
            $path,
            $callback,
            $name !== '' ? $name : null,
            $middlewares,
            [],
            $attributes,
            [],
            $scope !== '' ? $scope : $defaultScope,
            $auth,
            $permission,
            'optional',
            $csrf,
            null,
            null,
            null,
            [],
            null,
            $responses
        );
    }

    public function mapArrayToRouteContribution(array $data, string $owner): ?RouteContribution
    {
        $path = '';
        if (isset($data['path']) && is_string($data['path'])) {
            $path = $data['path'];
        } elseif (isset($data['uri']) && is_string($data['uri'])) {
            $path = $data['uri'];
        } elseif (isset($data['href']) && is_string($data['href'])) {
            $path = $data['href'];
        }

        $handler = $data['handler'] ?? $data['callback'] ?? $data['controller'] ?? null;
        if ($path === '' || $handler === null) {
            return null;
        }

        $methods = (array)($data['methods'] ?? ['GET']);
        $name = isset($data['name']) && is_string($data['name']) ? $data['name'] : null;
        $scope = isset($data['scope']) && is_string($data['scope']) ? $data['scope'] : 'web';
        $auth = isset($data['auth']) && is_string($data['auth']) ? $data['auth'] : (isset($data['authentication']) && is_string($data['authentication']) ? $data['authentication'] : 'public');
        $permission = isset($data['permission']) && is_string($data['permission']) ? $data['permission'] : null;
        $csrf = isset($data['csrf']) && is_string($data['csrf']) ? $data['csrf'] : ($scope === 'api' ? 'disabled' : 'enabled');
        $rateLimit = isset($data['rateLimitProfile']) && is_string($data['rateLimitProfile']) ? $data['rateLimitProfile'] : null;
        $cacheProfile = isset($data['cacheProfile']) && is_string($data['cacheProfile']) ? $data['cacheProfile'] : null;
        $seoProfile = isset($data['seoProfile']) && is_string($data['seoProfile']) ? $data['seoProfile'] : null;
        $navigation = isset($data['navigation']) ? (is_string($data['navigation']) ? $data['navigation'] : (is_array($data['navigation']) ? (json_encode($data['navigation']) ?: null) : (string)$data['navigation'])) : null;
        $tenant = isset($data['tenant']) && is_string($data['tenant']) ? $data['tenant'] : 'optional';

        return new RouteContribution(
            $owner,
            $name ?? ($owner . ':' . md5($path)),
            $methods,
            $path,
            $handler,
            $name,
            (array)($data['middlewares'] ?? []),
            (array)($data['parameterRules'] ?? []),
            (array)($data['localizedMetadata'] ?? []),
            (array)($data['attributes'] ?? []),
            $scope,
            $auth,
            $permission,
            $tenant,
            $csrf,
            $rateLimit,
            $cacheProfile,
            $seoProfile,
            (array)($data['assetHandles'] ?? []),
            $navigation,
            (array)($data['responses'] ?? [])
        );
    }
}
