<?php

declare(strict_types=1);

use App\GraphQL\GraphQLController;
use App\Http\Controllers\Admin\AdminAuditController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminContactController;
use App\Http\Controllers\Admin\AdminLanguageController;
use App\Http\Controllers\Admin\AdminLogController;
use App\Http\Controllers\Admin\AdminMemberController;
use App\Http\Controllers\Admin\AdminPluginController;
use App\Http\Controllers\Admin\AdminPrivateMessageController;
use App\Http\Controllers\Admin\AdminQueueController;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminSocialController;
use App\Http\Controllers\Admin\AdminThemeController;
use App\Http\Controllers\Admin\AdminTopicController;
use App\Http\Controllers\Admin\AdminUiShowcaseController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Web\AdminBuilderWebController;
use App\Http\Controllers\Web\ForumController;
use App\Metrics\MetricsCollector;

$tree = [
    'public' => [
        'forum.index' => [
            'name' => 'forum.index',
            'callback' => [ForumController::class, 'index'],
            'methods' => ['GET'],
            'href' => 'routes.home',
            'slug' => '/',
        ],
        'healthz' => [
            'name' => 'healthz',
            'callback' => [HealthController::class, 'healthz'],
            'methods' => ['GET'],
            'href' => 'routes.healthz',
            'slug' => '/healthz',
        ],
        'readyz' => [
            'name' => 'readyz',
            'callback' => [HealthController::class, 'readyz'],
            'methods' => ['GET'],
            'href' => 'routes.readyz',
            'slug' => '/readyz',
        ],
        'metrics' => [
            'name' => 'metrics',
            'callback' => function () {
                $collector = new MetricsCollector();
                return $collector->toResponse();
            },
            'methods' => ['GET'],
            'href' => 'routes.metrics',
            'slug' => '/metrics',
        ],
        'graphql' => [
            'name' => 'graphql',
            'callback' => [GraphQLController::class, 'handle'],
            'methods' => ['POST'],
            'href' => 'routes.graphql',
            'slug' => '/graphql',
        ],
        'static.themes' => [
            'name' => 'static.themes',
            'callback' => function ($request) {
                $path = $request->getAttribute('path') ?? '';
                $controller = new AssetController();
                return $controller->serveThemeAsset($path);
            },
            'methods' => ['GET'],
            'href' => 'routes.static_themes',
            'slug' => '/themes/{path:.*}',
        ],
        'static.assets' => [
            'name' => 'static.assets',
            'callback' => function ($request) {
                $path = $request->getAttribute('path') ?? '';
                $controller = new AssetController();
                return $controller->servePublicAsset($path);
            },
            'methods' => ['GET'],
            'href' => 'routes.static_assets',
            'slug' => '/assets/{path:.*}',
        ],
    ],
    'admin' => [
        'prefix_href' => 'routes.admin_prefix',
        'prefix_slug' => '/' . (function_exists('admin_prefix') ? admin_prefix() : 'admin'),
        'permission' => 'admin.access',
        'middlewares' => [],
        'children' => [
            'admin.login' => [
                'name' => 'admin.login',
                'callback' => [AdminAuthController::class, 'showLogin'],
                'methods' => ['GET'],
                'href' => 'routes.admin_login',
                'slug' => '/login',
                'permission' => null,
            ],
            'admin.login.post' => [
                'name' => 'admin.login.post',
                'callback' => [AdminAuthController::class, 'login'],
                'methods' => ['POST'],
                'href' => 'routes.admin_login_post',
                'slug' => '/login',
                'permission' => null,
            ],
            'admin.logout' => [
                'name' => 'admin.logout',
                'callback' => [AdminAuthController::class, 'logout'],
                'methods' => ['GET', 'POST'],
                'href' => 'routes.admin_logout',
                'slug' => '/logout',
                'permission' => null,
            ],
            'admin.dashboard' => [
                'name' => 'admin.dashboard',
                'callback' => [AdminBuilderWebController::class, 'dashboard'],
                'methods' => ['GET'],
                'href' => 'routes.dashboard',
                'slug' => '',
                'permission' => 'admin.access',
            ],
            'admin.builder' => [
                'name' => 'admin.builder',
                'callback' => [AdminBuilderWebController::class, 'builder'],
                'methods' => ['GET'],
                'href' => 'routes.builder',
                'slug' => '/builder/{slug}',
                'permission' => 'admin.builder',
            ],
            'admin.themes.customize' => [
                'name' => 'admin.themes.customize',
                'callback' => [AdminBuilderWebController::class, 'customizer'],
                'methods' => ['GET'],
                'href' => 'routes.themes_customize',
                'slug' => '/themes/customize',
                'permission' => 'admin.themes',
            ],
            'admin.ui_showcase' => [
                'name' => 'admin.ui_showcase',
                'callback' => [AdminUiShowcaseController::class, 'showcase'],
                'methods' => ['GET'],
                'href' => 'routes.ui_showcase',
                'slug' => '/ui-showcase',
                'permission' => 'admin.access',
            ],
            'admin.plugins' => [
                'name' => 'admin.plugins',
                'callback' => [AdminPluginController::class, 'index'],
                'methods' => ['GET', 'POST'],
                'href' => 'routes.plugins',
                'slug' => '/plugins',
                'permission' => 'admin.plugins',
            ],
            'admin.themes' => [
                'name' => 'admin.themes',
                'callback' => [AdminThemeController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.themes',
                'slug' => '/themes',
                'permission' => 'admin.themes',
            ],
            'admin.languages' => [
                'name' => 'admin.languages',
                'callback' => [AdminLanguageController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.languages',
                'slug' => '/languages',
                'permission' => 'admin.languages',
            ],
            'admin.categories' => [
                'name' => 'admin.categories',
                'callback' => [AdminCategoryController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.categories',
                'slug' => '/categories',
                'permission' => 'admin.categories',
            ],
            'admin.categories.store' => [
                'name' => 'admin.categories.store',
                'callback' => [AdminCategoryController::class, 'store'],
                'methods' => ['POST'],
                'href' => 'routes.categories_store',
                'slug' => '/categories',
                'permission' => 'admin.categories',
            ],
            'admin.categories.delete' => [
                'name' => 'admin.categories.delete',
                'callback' => [AdminCategoryController::class, 'delete'],
                'methods' => ['POST'],
                'href' => 'routes.categories_delete',
                'slug' => '/categories/delete/{id}',
                'permission' => 'admin.categories',
            ],
            'admin.topics' => [
                'name' => 'admin.topics',
                'callback' => [AdminTopicController::class, 'index'],
                'methods' => ['GET', 'POST'],
                'href' => 'routes.topics',
                'slug' => '/topics',
                'permission' => 'admin.topics',
            ],
            'admin.members' => [
                'name' => 'admin.members',
                'callback' => [AdminMemberController::class, 'index'],
                'methods' => ['GET', 'POST'],
                'href' => 'routes.members',
                'slug' => '/members',
                'permission' => 'admin.members',
            ],
            'admin.roles' => [
                'name' => 'admin.roles',
                'callback' => [AdminRoleController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.roles',
                'slug' => '/roles',
                'permission' => 'admin.roles',
            ],
            'admin.roles.edit' => [
                'name' => 'admin.roles.edit',
                'callback' => [AdminRoleController::class, 'edit'],
                'methods' => ['GET'],
                'href' => 'routes.roles_edit',
                'slug' => '/roles/edit/{id}',
                'permission' => 'admin.roles',
            ],
            'admin.roles.store' => [
                'name' => 'admin.roles.store',
                'callback' => [AdminRoleController::class, 'store'],
                'methods' => ['POST'],
                'href' => 'routes.roles_store',
                'slug' => '/roles/permissions',
                'permission' => 'admin.roles',
            ],
            'admin.roles.create' => [
                'name' => 'admin.roles.create',
                'callback' => [AdminRoleController::class, 'create'],
                'methods' => ['GET', 'POST'],
                'href' => 'routes.roles_create',
                'slug' => '/roles/create',
                'permission' => 'admin.roles',
            ],
            'admin.roles.update' => [
                'name' => 'admin.roles.update',
                'callback' => [AdminRoleController::class, 'update'],
                'methods' => ['POST'],
                'href' => 'routes.roles_store',
                'slug' => '/roles/update',
                'permission' => 'admin.roles',
            ],
            'admin.roles.delete' => [
                'name' => 'admin.roles.delete',
                'callback' => [AdminRoleController::class, 'delete'],
                'methods' => ['POST'],
                'href' => 'routes.roles_delete',
                'slug' => '/roles/delete/{id}',
                'permission' => 'admin.roles',
            ],
            'admin.contact' => [
                'name' => 'admin.contact',
                'callback' => [AdminContactController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.contact',
                'slug' => '/contact',
                'permission' => 'admin.contact',
            ],
            'admin.social' => [
                'name' => 'admin.social',
                'callback' => [AdminSocialController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.social',
                'slug' => '/social',
                'permission' => 'admin.social',
            ],
            'admin.private_messages' => [
                'name' => 'admin.private_messages',
                'callback' => [AdminPrivateMessageController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.private_messages',
                'slug' => '/private-messages',
                'permission' => 'admin.private_messages',
            ],
            'admin.settings' => [
                'name' => 'admin.settings',
                'callback' => [AdminSettingsController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.settings',
                'slug' => '/settings',
                'permission' => 'admin.settings',
            ],
            'admin.settings.index' => [
                'name' => 'admin.settings.index',
                'callback' => [AdminSettingsController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.settings',
                'slug' => '/settings',
                'permission' => 'admin.settings',
            ],
            'admin.settings.store' => [
                'name' => 'admin.settings.store',
                'callback' => [AdminSettingsController::class, 'store'],
                'methods' => ['POST'],
                'href' => 'routes.settings',
                'slug' => '/settings',
                'permission' => 'admin.settings',
            ],
            'admin.search.live' => [
                'name' => 'admin.search.live',
                'callback' => [\App\Http\Controllers\Admin\AdminSearchController::class, 'liveSearch'],
                'methods' => ['GET'],
                'href' => 'routes.search_live',
                'slug' => '/search/live',
                'permission' => 'admin.access',
            ],
            'admin.audit' => [
                'name' => 'admin.audit',
                'callback' => [AdminAuditController::class, 'index'],
                'methods' => ['GET'],
                'href' => 'routes.audit',
                'slug' => '/audit',
                'permission' => 'admin.access',
            ],
            'admin.logs' => [
                'name' => 'admin.logs',
                'callback' => [AdminLogController::class, 'logs'],
                'methods' => ['GET'],
                'href' => 'routes.logs',
                'slug' => '/logs',
                'permission' => 'admin.access',
            ],
            'admin.queue' => [
                'name' => 'admin.queue',
                'callback' => [AdminQueueController::class, 'stats'],
                'methods' => ['GET'],
                'href' => 'routes.queue',
                'slug' => '/queue',
                'permission' => 'admin.access',
            ],
        ],
    ],
];

if (!function_exists('flatten_route_tree')) {
    function flatten_route_tree(array $nodes, string $parentPrefixHref = '', string $parentPrefixSlug = '', array $parentMiddlewares = [], ?string $parentPermission = null): array
    {
        $result = [];

        foreach ($nodes as $key => $node) {
            if (!is_array($node)) {
                continue;
            }

            $currentPrefixHref = $parentPrefixHref;
            if (isset($node['prefix_href'])) {
                $currentPrefixHref = $node['prefix_href'];
            }

            $currentPrefixSlug = $parentPrefixSlug;
            if (isset($node['prefix_slug'])) {
                $currentPrefixSlug = rtrim($parentPrefixSlug . '/' . ltrim($node['prefix_slug'], '/'), '/');
            }

            $middlewares = array_merge($parentMiddlewares, $node['middlewares'] ?? []);
            $permission = $node['permission'] ?? $parentPermission;

            if (isset($node['children']) && is_array($node['children'])) {
                $childrenFlat = flatten_route_tree($node['children'], $currentPrefixHref, $currentPrefixSlug, $middlewares, $permission);
                $result = array_merge($result, $childrenFlat);
            }

            if (isset($node['callback'])) {
                $name = $node['name'] ?? (is_string($key) ? $key : '');

                $hrefKey = $node['href'] ?? '';
                $slug = $node['slug'] ?? '';

                $result[$name] = [
                    'name' => $name,
                    'callback' => $node['callback'],
                    'methods' => $node['methods'] ?? ['GET'],
                    'href' => $hrefKey,
                    'prefix_href' => $currentPrefixHref,
                    'slug' => $slug,
                    'prefix_slug' => $currentPrefixSlug,
                    'middlewares' => $middlewares,
                    'permission' => $permission,
                ];
            }
        }

        return $result;
    }
}

return flatten_route_tree($tree);
