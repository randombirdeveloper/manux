<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\Extension\RouteContribution;
use Framework\Contracts\RouterInterface;

final class RouteInstaller implements ContributionInstallerInterface
{
    private RouterInterface $router;
    private array $installedRoutes = [];

    public function __construct(RouterInterface $router)
    {
        $this->router = $router;
    }

    public function install(string $extensionId, array $contributions): void
    {
        foreach ($contributions as $route) {
            if ($route instanceof RouteContribution) {
                $path = $route->getPath();
                $handler = $route->getHandler();
                $middlewares = $route->getMiddlewares();
                $name = $route->getName();
                $metadata = $route->getLocalizedMetadata();
                foreach ($route->getMethods() as $m) {
                    $method = strtoupper((string)$m);
                    if (method_exists($this->router, 'addRoute')) {
                        $this->router->addRoute($method, $path, $handler, $middlewares, $name, $metadata);
                    }
                    $this->installedRoutes[$extensionId][] = [
                        'method' => $method,
                        'path' => $path,
                    ];
                }
            } elseif (is_array($route)) {
                if (isset($route['method'], $route['path'], $route['handler'])) {
                    $method = strtoupper((string)$route['method']);
                    $path = (string)$route['path'];
                    $handler = $route['handler'];

                    $this->router->addRoute($method, $path, $handler);
                    $this->installedRoutes[$extensionId][] = [
                        'method' => $method,
                        'path' => $path,
                    ];
                } elseif (isset($route['methods'], $route['callback'])) {
                    $paths = [];
                    $rawPath = (string)($route['path'] ?? '');
                    $prefixHref = (string)($route['prefix_href'] ?? '');
                    $childHref = (string)($route['href'] ?? '');
                    $prefixSlug = (string)($route['prefix_slug'] ?? '');
                    $slug = (string)($route['slug'] ?? '');

                    if (($prefixHref !== '' || $childHref !== '') && function_exists('__')) {
                        $locales = function_exists('supported_locales') ? (array)supported_locales() : (function_exists('config') ? (array)config('localization.locales', config('app.supported_locales', [])) : []);
                        foreach ($locales as $loc) {
                            $p = $prefixHref !== '' ? (string)__($prefixHref, [], $loc) : '';
                            if ($p === $prefixHref || str_starts_with($p, 'routes.')) {
                                $p = $prefixSlug;
                            }
                            $c = $childHref !== '' ? (string)__($childHref, [], $loc) : '';
                            if ($c === $childHref || str_starts_with($c, 'routes.')) {
                                $c = $slug;
                            }
                            $full = '/' . trim(trim($p, '/') . '/' . trim($c, '/'), '/');
                            $paths[$full === '//' ? '/' : $full] = true;
                        }
                    } elseif ($prefixSlug !== '' || $slug !== '') {
                        $full = '/' . trim(trim($prefixSlug, '/') . '/' . trim($slug, '/'), '/');
                        $paths[$full === '//' ? '/' : $full] = true;
                    } elseif ($rawPath !== '') {
                        $paths[$rawPath] = true;
                    } else {
                        $paths['/'] = true;
                    }

                    $handler = $route['callback'];
                    $middlewares = (array)($route['middlewares'] ?? []);
                    $name = $route['name'] ?? null;
                    $metadata = isset($route['navigation']) ? ['navigation' => $route['navigation']] : [];
                    foreach ((array)$route['methods'] as $m) {
                        $method = strtoupper((string)$m);
                        foreach (array_keys($paths) as $path) {
                            $this->router->addRoute($method, $path, $handler, $middlewares, $name, $metadata);
                            $this->installedRoutes[$extensionId][] = [
                                'method' => $method,
                                'path' => $path,
                            ];
                        }
                    }
                }
            } elseif (is_object($route) && method_exists($route, 'getMethods') && method_exists($route, 'getCallback')) {
                $paths = [];
                $rawPath = method_exists($route, 'getPath') ? (string)($route->getPath() ?? '') : '';
                $prefixHref = method_exists($route, 'getPrefixHref') ? (string)($route->getPrefixHref() ?? '') : '';
                $childHref = method_exists($route, 'getHref') ? (string)($route->getHref() ?? '') : '';
                $prefixSlug = method_exists($route, 'getPrefixSlug') ? (string)($route->getPrefixSlug() ?? '') : '';
                $slug = method_exists($route, 'getSlug') ? (string)($route->getSlug() ?? '') : '';

                if (($prefixHref !== '' || $childHref !== '') && function_exists('__')) {
                    $locales = function_exists('supported_locales') ? (array)supported_locales() : (function_exists('config') ? (array)config('localization.locales', config('app.supported_locales', [])) : []);
                    foreach ($locales as $loc) {
                        $p = $prefixHref !== '' ? (string)__($prefixHref, [], $loc) : '';
                        if ($p === $prefixHref || str_starts_with($p, 'routes.')) {
                            $p = $prefixSlug;
                        }
                        $c = $childHref !== '' ? (string)__($childHref, [], $loc) : '';
                        if ($c === $childHref || str_starts_with($c, 'routes.')) {
                            $c = $slug;
                        }
                        $full = '/' . trim(trim($p, '/') . '/' . trim($c, '/'), '/');
                        $paths[$full === '//' ? '/' : $full] = true;
                    }
                } elseif ($prefixSlug !== '' || $slug !== '') {
                    $full = '/' . trim(trim($prefixSlug, '/') . '/' . trim($slug, '/'), '/');
                    $paths[$full === '//' ? '/' : $full] = true;
                } elseif ($rawPath !== '') {
                    $paths[$rawPath] = true;
                } else {
                    $paths['/'] = true;
                }

                $handler = $route->getCallback();
                $middlewares = method_exists($route, 'getMiddlewares') ? (array)$route->getMiddlewares() : [];
                $name = method_exists($route, 'getName') ? $route->getName() : null;
                $metadata = method_exists($route, 'getNavigation') ? ['navigation' => $route->getNavigation()] : [];
                foreach ($route->getMethods() as $m) {
                    $method = strtoupper((string)$m);
                    foreach (array_keys($paths) as $path) {
                        if (method_exists($this->router, 'addRoute')) {
                            $this->router->addRoute($method, $path, $handler, $middlewares, $name, $metadata);
                        }
                        $this->installedRoutes[$extensionId][] = [
                            'method' => $method,
                            'path' => $path,
                        ];
                    }
                }
            }
        }
    }

    public function uninstall(string $extensionId): void
    {
        if (isset($this->installedRoutes[$extensionId])) {
            foreach ($this->installedRoutes[$extensionId] as $installed) {
                $this->router->removeRoute($installed['method'], $installed['path']);
            }
            unset($this->installedRoutes[$extensionId]);
        }
    }

    public function getInstalledRoutes(): array
    {
        return $this->installedRoutes;
    }
}
