<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\AssetContribution;
use Framework\Contracts\Extension\CommandContribution;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\MiddlewareContribution;
use Framework\Contracts\Extension\NavigationContribution;
use Framework\Contracts\Extension\PermissionContribution;
use Framework\Contracts\Extension\SeoContribution;
use Framework\Contracts\Extension\SitemapContribution;
use Framework\Contracts\Extension\TranslationContribution;
use Framework\Contracts\Extension\ViewContribution;

final class DeclarativeContributionLoader
{
    private DeclarativeRouteMapper $routeMapper;

    public function __construct(?DeclarativeRouteMapper $routeMapper = null)
    {
        $this->routeMapper = $routeMapper ?? new DeclarativeRouteMapper();
    }

    public function loadRoutes(ExtensionManifest $manifest): array
    {
        return $this->routeMapper->loadRoutes($manifest);
    }

    public function loadTranslations(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $resources = $manifest->getResources();
        $translations = [];

        foreach ($resources->getTranslations() as $entry) {
            if (!is_array($entry) || ($entry['registration'] ?? 'declarative') !== 'declarative') {
                continue;
            }
            $path = (string)($entry['path'] ?? '');
            $namespace = (string)($entry['namespace'] ?? $owner);
            if ($path !== '') {
                $fullPath = $manifest->getBasePath() !== ''
                    ? rtrim($manifest->getBasePath(), '/') . '/' . ltrim($path, '/')
                    : $path;
                $translations[] = new TranslationContribution($owner, '*', $namespace, $fullPath);
            }
        }

        return $translations;
    }

    public function loadViews(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $resources = $manifest->getResources();
        $views = [];

        foreach ($resources->getViews() as $entry) {
            if (!is_array($entry) || ($entry['registration'] ?? 'declarative') !== 'declarative') {
                continue;
            }
            $path = (string)($entry['path'] ?? '');
            $namespace = (string)($entry['namespace'] ?? $owner);
            if ($path !== '') {
                $fullPath = $manifest->getBasePath() !== ''
                    ? rtrim($manifest->getBasePath(), '/') . '/' . ltrim($path, '/')
                    : $path;
                $views[] = new ViewContribution($owner, $namespace, $fullPath);
            }
        }

        return $views;
    }

    public function loadAssets(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $resources = $manifest->getResources();
        $assets = [];

        foreach ($resources->getAssets() as $entry) {
            if (!is_array($entry) || ($entry['registration'] ?? 'declarative') !== 'declarative') {
                continue;
            }
            $handle = (string)($entry['handle'] ?? '');
            $type = (string)($entry['type'] ?? 'script');
            $path = (string)($entry['path'] ?? '');
            $scope = (string)($entry['scope'] ?? 'route');
            $dependencies = (array)($entry['dependencies'] ?? []);
            $loading = (string)($entry['loading'] ?? 'defer');
            $attributes = (array)($entry['attributes'] ?? []);
            $conditions = (array)($entry['conditions'] ?? []);

            if ($handle !== '') {
                $assets[] = new AssetContribution(
                    $owner,
                    $handle,
                    $type,
                    $path,
                    $scope,
                    $dependencies,
                    $loading,
                    $attributes,
                    $conditions
                );
            }
        }

        return $assets;
    }

    public function loadCommands(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $contributions = $manifest->getContributions();
        $commands = [];

        foreach ($contributions->getCommands() as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $name = (string)($entry['name'] ?? '');
            $service = (string)($entry['service'] ?? '');
            if ($name !== '' && $service !== '') {
                $commands[] = new CommandContribution($name, $service, $owner);
            }
        }

        return $commands;
    }

    public function loadMiddlewares(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $contributions = $manifest->getContributions();
        $middlewares = [];

        foreach ($contributions->getMiddlewares() as $entry) {
            if ($entry instanceof MiddlewareContribution) {
                $middlewares[] = $entry->withOwner($owner);
                continue;
            }
            if (!is_array($entry)) {
                continue;
            }
            $alias = (string)($entry['alias'] ?? $entry['name'] ?? '');
            $service = (string)($entry['service'] ?? $entry['class'] ?? $alias);
            $stage = (string)($entry['stage'] ?? 'application');
            $priority = (int)($entry['priority'] ?? 100);
            $before = (array)($entry['before'] ?? []);
            $after = (array)($entry['after'] ?? []);
            $conditions = (array)($entry['conditions'] ?? []);

            if ($alias !== '' && $service !== '') {
                $middlewares[] = new MiddlewareContribution(
                    $alias,
                    $service,
                    $stage,
                    $priority,
                    $before,
                    $after,
                    $conditions,
                    $owner
                );
            }
        }

        return $middlewares;
    }

    public function loadPermissions(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $contributions = $manifest->getContributions();
        $permissions = [];

        foreach ($contributions->getPermissions() as $entry) {
            if ($entry instanceof PermissionContribution) {
                $permissions[] = $entry->withOwner($owner);
            } elseif (is_array($entry)) {
                $key = (string)($entry['key'] ?? $entry['name'] ?? '');
                $title = (string)($entry['title'] ?? $entry['label'] ?? $key);
                $group = (string)($entry['group'] ?? $entry['category'] ?? 'general');
                $description = (string)($entry['description'] ?? '');
                $defaultRoles = (array)($entry['defaultRoles'] ?? ['admin']);
                if ($key !== '') {
                    $permissions[] = new PermissionContribution($owner, $key, $title, $description, $group, $defaultRoles);
                }
            }
        }

        return $permissions;
    }

    public function loadSeo(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $contributions = $manifest->getContributions();
        $seo = [];

        foreach ($contributions->getSeo() as $entry) {
            if ($entry instanceof SeoContribution) {
                $seo[] = $entry->withOwner($owner);
            } elseif (is_array($entry)) {
                $routePattern = (string)($entry['routePattern'] ?? $entry['key'] ?? '');
                $titlePattern = isset($entry['titlePattern']) ? (string)$entry['titlePattern'] : null;
                $descriptionPattern = isset($entry['descriptionPattern']) ? (string)$entry['descriptionPattern'] : null;
                $robots = (string)($entry['robots'] ?? 'index,follow');
                $structuredDataProvider = isset($entry['structuredDataProvider']) ? (string)$entry['structuredDataProvider'] : null;
                $canonicalAllowlist = (array)($entry['canonicalAllowlist'] ?? []);
                if ($routePattern !== '') {
                    $seo[] = new SeoContribution($owner, $routePattern, $titlePattern, $descriptionPattern, $robots, $structuredDataProvider, $canonicalAllowlist);
                }
            }
        }

        return $seo;
    }

    public function loadSitemaps(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $contributions = $manifest->getContributions();
        $sitemaps = [];

        foreach ($contributions->getSitemaps() as $entry) {
            if ($entry instanceof SitemapContribution) {
                $sitemaps[] = $entry->withOwner($owner);
            } elseif (is_array($entry)) {
                $section = (string)($entry['section'] ?? $entry['key'] ?? '');
                $providerClass = (string)($entry['providerClass'] ?? $entry['service'] ?? '');
                $changeFreq = (string)($entry['changefreq'] ?? $entry['changeFreq'] ?? 'weekly');
                $priority = (float)($entry['priority'] ?? 0.5);
                $limit = (int)($entry['limit'] ?? 50000);
                if ($section !== '' && $providerClass !== '') {
                    $sitemaps[] = new SitemapContribution($owner, $section, $providerClass, $changeFreq, $priority, $limit);
                }
            }
        }

        return $sitemaps;
    }

    public function loadMenus(ExtensionManifest $manifest): array
    {
        $owner = $manifest->getId();
        $menus = [];

        foreach ($manifest->getContributions()->getMenus() as $entry) {
            if ($entry instanceof NavigationContribution) {
                $menus[] = $entry->withOwner($owner);
                continue;
            }
            if (!is_array($entry)) {
                continue;
            }

            $id = (string)($entry['id'] ?? '');
            $location = (string)($entry['location'] ?? 'primary');
            $label = (string)($entry['label'] ?? '');
            $url = (string)($entry['url'] ?? '');
            if ($id === '' || $label === '' || $url === '') {
                continue;
            }

            $menus[] = new NavigationContribution(
                $owner,
                $id,
                $location,
                $label,
                $url,
                isset($entry['icon']) ? (string)$entry['icon'] : null,
                isset($entry['permission']) ? (string)$entry['permission'] : null,
                (int)($entry['order'] ?? 50),
                isset($entry['badge']) ? (string)$entry['badge'] : null,
                (array)($entry['attributes'] ?? [])
            );
        }

        return $menus;
    }
}
