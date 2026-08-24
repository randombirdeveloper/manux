<?php

declare(strict_types=1);

use App\GraphQL\GraphQLController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminContactController;
use App\Http\Controllers\Admin\AdminLanguageController;
use App\Http\Controllers\Admin\AdminMemberController;
use App\Http\Controllers\Admin\AdminPluginController;
use App\Http\Controllers\Admin\AdminPrivateMessageController;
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

return [
    'forum.index' => [
        'name' => 'forum.index',
        'callback' => [ForumController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.home',
        'slug' => '/',
        'middlewares' => [],
        'permission' => null,
    ],
    'admin.dashboard' => [
        'name' => 'admin.dashboard',
        'callback' => [AdminBuilderWebController::class, 'dashboard'],
        'methods' => ['GET'],
        'href' => 'routes.admin_dashboard',
        'slug' => '/admin',
        'middlewares' => [],
        'permission' => 'admin.access',
    ],
    'admin.builder' => [
        'name' => 'admin.builder',
        'callback' => [AdminBuilderWebController::class, 'builder'],
        'methods' => ['GET'],
        'href' => 'routes.admin_builder',
        'slug' => '/admin/builder/{slug}',
        'middlewares' => [],
        'permission' => 'admin.builder',
    ],
    'admin.themes.customize' => [
        'name' => 'admin.themes.customize',
        'callback' => [AdminBuilderWebController::class, 'customizer'],
        'methods' => ['GET'],
        'href' => 'routes.admin_theme_customize',
        'slug' => '/admin/themes/customize',
        'middlewares' => [],
        'permission' => 'admin.themes',
    ],
    'admin.ui_showcase' => [
        'name' => 'admin.ui_showcase',
        'callback' => [AdminUiShowcaseController::class, 'showcase'],
        'methods' => ['GET'],
        'href' => 'routes.admin_ui_showcase',
        'slug' => '/admin/ui-showcase',
        'middlewares' => [],
        'permission' => 'admin.access',
    ],
    'admin.plugins' => [
        'name' => 'admin.plugins',
        'callback' => [AdminPluginController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_plugins',
        'slug' => '/admin/plugins',
        'middlewares' => [],
        'permission' => 'admin.plugins',
    ],
    'admin.themes' => [
        'name' => 'admin.themes',
        'callback' => [AdminThemeController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_themes',
        'slug' => '/admin/themes',
        'middlewares' => [],
        'permission' => 'admin.themes',
    ],
    'admin.languages' => [
        'name' => 'admin.languages',
        'callback' => [AdminLanguageController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_languages',
        'slug' => '/admin/languages',
        'middlewares' => [],
        'permission' => 'admin.languages',
    ],
    'admin.categories' => [
        'name' => 'admin.categories',
        'callback' => [AdminCategoryController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_categories',
        'slug' => '/admin/categories',
        'middlewares' => [],
        'permission' => 'admin.categories',
    ],
    'admin.topics' => [
        'name' => 'admin.topics',
        'callback' => [AdminTopicController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_topics',
        'slug' => '/admin/topics',
        'middlewares' => [],
        'permission' => 'admin.topics',
    ],
    'admin.members' => [
        'name' => 'admin.members',
        'callback' => [AdminMemberController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_members',
        'slug' => '/admin/members',
        'middlewares' => [],
        'permission' => 'admin.members',
    ],
    'admin.roles' => [
        'name' => 'admin.roles',
        'callback' => [AdminRoleController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_roles',
        'slug' => '/admin/roles',
        'middlewares' => [],
        'permission' => 'admin.roles',
    ],
    'admin.contact' => [
        'name' => 'admin.contact',
        'callback' => [AdminContactController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_contact',
        'slug' => '/admin/contact',
        'middlewares' => [],
        'permission' => 'admin.contact',
    ],
    'admin.social' => [
        'name' => 'admin.social',
        'callback' => [AdminSocialController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_social',
        'slug' => '/admin/social',
        'middlewares' => [],
        'permission' => 'admin.social',
    ],
    'admin.private_messages' => [
        'name' => 'admin.private_messages',
        'callback' => [AdminPrivateMessageController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_private_messages',
        'slug' => '/admin/private-messages',
        'middlewares' => [],
        'permission' => 'admin.private_messages',
    ],
    'admin.settings.index' => [
        'name' => 'admin.settings.index',
        'callback' => [AdminSettingsController::class, 'index'],
        'methods' => ['GET'],
        'href' => 'routes.admin_settings',
        'slug' => '/admin/settings',
        'middlewares' => [],
        'permission' => 'admin.settings',
    ],
    'admin.settings.store' => [
        'name' => 'admin.settings.store',
        'callback' => [AdminSettingsController::class, 'store'],
        'methods' => ['POST'],
        'href' => 'routes.admin_settings',
        'slug' => '/admin/settings',
        'middlewares' => [],
        'permission' => 'admin.settings',
    ],
    'healthz' => [
        'name' => 'healthz',
        'callback' => [HealthController::class, 'healthz'],
        'methods' => ['GET'],
        'href' => 'routes.healthz',
        'slug' => '/healthz',
        'middlewares' => [],
        'permission' => null,
    ],
    'readyz' => [
        'name' => 'readyz',
        'callback' => [HealthController::class, 'readyz'],
        'methods' => ['GET'],
        'href' => 'routes.readyz',
        'slug' => '/readyz',
        'middlewares' => [],
        'permission' => null,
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
        'middlewares' => [],
        'permission' => null,
    ],
    'graphql' => [
        'name' => 'graphql',
        'callback' => [GraphQLController::class, 'handle'],
        'methods' => ['POST'],
        'href' => 'routes.graphql',
        'slug' => '/graphql',
        'middlewares' => [],
        'permission' => null,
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
        'middlewares' => [],
        'permission' => null,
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
        'middlewares' => [],
        'permission' => null,
    ],
];
