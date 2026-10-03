<?php

declare(strict_types=1);

namespace App\Core\Routing\Export;

use App\Core\Routing\RouteCatalog;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;

final class E2EManifestExporter implements ExporterInterface
{
    private array $specMap = [
        'forum.index' => 'tests/E2E/pages/home.spec.js',
        'home' => 'tests/E2E/pages/home.spec.js',
        'categories.index' => 'tests/E2E/pages/forum-index.spec.js',
        'threads.index' => 'tests/E2E/pages/thread-list.spec.js',
        'threads.show' => 'tests/E2E/pages/thread-view.spec.js',
        'login' => 'tests/E2E/pages/auth.spec.js',
        'register' => 'tests/E2E/pages/auth.spec.js',
        'admin.builder' => 'tests/E2E/pages/admin-builder.spec.js',
        'admin.themes.customize' => 'tests/E2E/pages/admin-customizer.spec.js',
        'admin.login' => 'tests/E2E/pages/admin-login-layout.spec.js',
        'admin.forgot_password' => 'tests/E2E/pages/admin-forgot-password-layout.spec.js',
        'admin.categories' => 'tests/E2E/pages/admin-categories-layout.spec.js',
        'categories.show' => 'tests/E2E/pages/category-detail.spec.js',
    ];

    public function export(RouteCatalog $catalog): array
    {
        $catalog->ensureLoaded();
        $routes = $catalog->all();

        $manifestRoutes = [];
        foreach ($routes as $name => $definition) {
            $manifestRoutes[] = $this->formatRoute($name, $definition);
        }

        usort($manifestRoutes, static function (array $left, array $right): int {
            return strcmp((string)$left['path'], (string)$right['path']) ?: strcmp((string)$left['name'], (string)$right['name']);
        });

        return [
            'version' => '1.0.0',
            'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'total_routes' => count($manifestRoutes),
            'routes' => $manifestRoutes,
        ];
    }

    public function getDefaultFilename(): string
    {
        return 'routes.manifest.json';
    }

    private function formatRoute(string $name, RouteDefinition $definition): array
    {
        $path = $this->resolvePath($definition);
        $spec = $this->specMap[$name] ?? null;

        $entry = [
            'name' => $name,
            'path' => $path,
            'scope' => $definition->getScope()->value,
            'methods' => $definition->getMethods(),
            'authenticated' => $definition->isAuthenticated(),
            'permission' => $definition->getPermission(),
            'plugin' => $definition->getPlugin(),
            'policy_type' => $definition->getPolicyType(),
        ];

        if ($spec !== null) {
            $entry['spec'] = $spec;
        }

        return $entry;
    }

    private function resolvePath(RouteDefinition $definition): string
    {
        if ($definition->getScope() === RouteScope::API) {
            $apiPath = $definition->getPath() ?? '';
            return $apiPath !== '' ? $apiPath : '/' . $definition->getName();
        }

        $directPath = $definition->getPath();
        if ($directPath !== null && $directPath !== '') {
            return $directPath;
        }

        $prefix = (string)($definition->getPrefixSlug() ?? '');
        $slug = (string)($definition->getSlug() ?? '');

        $cleanPrefix = trim($prefix, '/');
        $cleanSlug = trim($slug, '/');

        if ($cleanPrefix === '' && $cleanSlug === '') {
            return '/';
        }

        if ($cleanPrefix !== '' && $cleanSlug !== '') {
            return '/' . $cleanPrefix . '/' . $cleanSlug;
        }

        return '/' . ($cleanPrefix !== '' ? $cleanPrefix : $cleanSlug);
    }
}
