<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Application\Contracts\EndpointResolverInterface;
use App\Core\Config;
use App\Core\I18n\UniversalCatalog;
use App\Core\I18n\UniversalCatalogInterface;
use InvalidArgumentException;

final class EndpointResolver implements EndpointResolverInterface
{
    private static ?self $defaultInstance = null;

    private UniversalCatalogInterface $universalCatalog;
    private ?RouteCatalog $routeCatalog;

    public function __construct(
        ?UniversalCatalogInterface $universalCatalog = null,
        ?RouteCatalog $routeCatalog = null
    ) {
        $this->universalCatalog = $universalCatalog ?? UniversalCatalog::getDefaultInstance();
        $this->routeCatalog = $routeCatalog;
    }

    public static function getDefaultInstance(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
        }

        return self::$defaultInstance;
    }

    public static function setDefaultInstance(?self $instance): void
    {
        self::$defaultInstance = $instance;
    }

    public function resolve(string $key, array $params = []): string
    {
        $template = $this->findTemplate($key);
        if ($template === null) {
            throw new InvalidArgumentException("Unknown endpoint or service key '{$key}'.");
        }

        return $this->interpolate($template, $params, $key);
    }

    public function url(string $key, array $params = []): string
    {
        $resolved = $this->resolve($key, $params);
        if (str_starts_with($resolved, 'http://') || str_starts_with($resolved, 'https://') || str_starts_with($resolved, '//')) {
            return $resolved;
        }

        return site_url($resolved);
    }

    public function manifest(): array
    {
        $endpoints = $this->universalCatalog->getGroup('endpoints');
        $flattened = [];
        $this->flattenGroup($endpoints, '', $flattened);

        if ($this->routeCatalog !== null) {
            foreach ($this->routeCatalog->forScope(RouteScope::API) as $name => $route) {
                $path = $route->getPath();
                if ($path !== null && $path !== '') {
                    $flattened[$name] = $path;
                }
            }
        }

        return $flattened;
    }

    private function findTemplate(string $key): ?string
    {
        if (str_starts_with($key, 'services.')) {
            $configKey = substr($key, 9);
            $override = Config::get('services.' . $configKey . '.url') ?? Config::get('services.' . $configKey);
            if (is_string($override) && $override !== '') {
                return $override;
            }

            $serviceVal = $this->universalCatalog->get($key);
            if (is_string($serviceVal) && $serviceVal !== '') {
                return $serviceVal;
            }
        }

        $endpointVal = $this->universalCatalog->get('endpoints.' . $key);
        if (is_string($endpointVal) && $endpointVal !== '') {
            return $endpointVal;
        }

        $directVal = $this->universalCatalog->get($key);
        if (is_string($directVal) && $directVal !== '') {
            return $directVal;
        }

        $catalog = $this->getRouteCatalog();
        if ($catalog->has($key)) {
            $route = $catalog->get($key);
            if ($route !== null && $route->getScope() === RouteScope::API) {
                return $route->getPath();
            }
        }

        return null;
    }

    private function interpolate(string $template, array $params, string $key): string
    {
        $usedKeys = [];

        $result = preg_replace_callback('/\{([a-zA-Z0-9_]+)(?::[^}]+)?\}|:([a-zA-Z0-9_]+)/', function (array $matches) use ($params, &$usedKeys, $key): string {
            $paramName = !empty($matches[1]) ? $matches[1] : (string)($matches[2] ?? '');
            if (!array_key_exists($paramName, $params)) {
                throw new InvalidArgumentException("Missing required parameter '{$paramName}' for endpoint '{$key}'.");
            }

            $usedKeys[$paramName] = true;
            return rawurlencode((string)$params[$paramName]);
        }, $template);

        return (string)$result;
    }

    private function getRouteCatalog(): RouteCatalog
    {
        if ($this->routeCatalog === null) {
            $this->routeCatalog = RouteCatalog::getDefaultInstance();
        }

        return $this->routeCatalog;
    }

    private function flattenGroup(array $data, string $prefix, array &$result): void
    {
        foreach ($data as $k => $v) {
            $fullKey = $prefix === '' ? (string)$k : $prefix . '.' . $k;
            if (is_array($v)) {
                $this->flattenGroup($v, $fullKey, $result);
            } elseif (is_string($v)) {
                $result[$fullKey] = $v;
            }
        }
    }
}
