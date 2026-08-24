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
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Web\AdminBuilderWebController;
use App\Http\Controllers\Web\ForumController;
use App\Http\Router;
use App\Metrics\MetricsCollector;

/** @var Router $router */

$router->get('/', [ForumController::class, 'index']);

$router->get('/admin', [AdminBuilderWebController::class, 'dashboard']);
$router->get('/admin/builder/{slug}', [AdminBuilderWebController::class, 'builder']);
$router->get('/admin/themes/customize', [AdminBuilderWebController::class, 'customizer']);

$router->get('/admin/ui-showcase', [AdminUiShowcaseController::class, 'showcase']);

$router->get('/admin/plugins', [AdminPluginController::class, 'index']);
$router->get('/admin/eklentiler', [AdminPluginController::class, 'index']);

$router->get('/admin/themes', [AdminThemeController::class, 'index']);
$router->get('/admin/temalar', [AdminThemeController::class, 'index']);
$router->get('/admin/themen', [AdminThemeController::class, 'index']);

$router->get('/admin/languages', [AdminLanguageController::class, 'index']);
$router->get('/admin/diller', [AdminLanguageController::class, 'index']);
$router->get('/admin/sprachen', [AdminLanguageController::class, 'index']);

$router->get('/admin/categories', [AdminCategoryController::class, 'index']);
$router->get('/admin/kategoriler', [AdminCategoryController::class, 'index']);
$router->get('/admin/kategorien', [AdminCategoryController::class, 'index']);

$router->get('/admin/topics', [AdminTopicController::class, 'index']);
$router->get('/admin/konular', [AdminTopicController::class, 'index']);
$router->get('/admin/themen-liste', [AdminTopicController::class, 'index']);

$router->get('/admin/members', [AdminMemberController::class, 'index']);
$router->get('/admin/uyeler', [AdminMemberController::class, 'index']);
$router->get('/admin/mitglieder', [AdminMemberController::class, 'index']);

$router->get('/admin/roles', [AdminRoleController::class, 'index']);
$router->get('/admin/roller', [AdminRoleController::class, 'index']);
$router->get('/admin/rollen', [AdminRoleController::class, 'index']);

$router->get('/admin/contact', [AdminContactController::class, 'index']);
$router->get('/admin/iletisim', [AdminContactController::class, 'index']);
$router->get('/admin/kontakt', [AdminContactController::class, 'index']);

$router->get('/admin/social', [AdminSocialController::class, 'index']);
$router->get('/admin/sosyal-medya', [AdminSocialController::class, 'index']);
$router->get('/admin/soziale-medien', [AdminSocialController::class, 'index']);

$router->get('/admin/private-messages', [AdminPrivateMessageController::class, 'index']);
$router->get('/admin/ozel-mesajlar', [AdminPrivateMessageController::class, 'index']);
$router->get('/admin/private-nachrichten', [AdminPrivateMessageController::class, 'index']);

$router->get('/admin/settings', [AdminSettingsController::class, 'index']);
$router->get('/admin/ayarlar', [AdminSettingsController::class, 'index']);
$router->get('/admin/einstellungen', [AdminSettingsController::class, 'index']);

$router->post('/admin/settings', [AdminSettingsController::class, 'store']);
$router->post('/admin/ayarlar', [AdminSettingsController::class, 'store']);
$router->post('/admin/einstellungen', [AdminSettingsController::class, 'store']);

$router->get('/healthz', [HealthController::class, 'healthz']);
$router->get('/readyz', [HealthController::class, 'readyz']);

$router->get('/metrics', function () {
    $collector = new MetricsCollector();
    return $collector->toResponse();
});

$router->post('/graphql', [GraphQLController::class, 'handle']);

$router->get('/themes/{path:.*}', function ($request) {
    $path = $request->getAttribute('path') ?? '';
    $controller = new \App\Http\Controllers\AssetController();
    return $controller->serveThemeAsset($path);
});

$router->get('/assets/{path:.*}', function ($request) {
    $path = $request->getAttribute('path') ?? '';
    $controller = new \App\Http\Controllers\AssetController();
    return $controller->servePublicAsset($path);
});
