<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Http\Controllers\Api\V1\ThemeEngineApiController;
use App\Http\Psr7Request;
use App\View\Theme\ThemeAssetEnqueuer;
use App\View\Theme\ThemeHookEngine;
use App\View\Theme\ThemeInheritanceResolver;
use App\View\Theme\ThemePackageInstaller;
use App\View\Theme\ThemePresetManager;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class MultiThemeEngineAdvancedTest extends TestCase
{
    private Connection $connection;

    public function setUp(): void
    {
        $this->connection = new Connection();
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
    }

    public function testThemeInheritanceResolverCascade(): void
    {
        $resolver = new ThemeInheritanceResolver();
        $path = $resolver->resolveTemplateCascade('layouts/main', 'light');

        $this->assertTrue(!empty($path));
        $this->assertTrue(file_exists($path));
    }

    public function testThemeAssetEnqueuerRendering(): void
    {
        $enqueuer = ThemeAssetEnqueuer::getInstance();
        $enqueuer->clear();

        $enqueuer->enqueueStyle('custom', '/themes/default/assets/css/style.css');
        $enqueuer->enqueueScript('app', '/themes/default/assets/js/core/app.js');

        $stylesHtml = $enqueuer->renderStyles();
        $scriptsHtml = $enqueuer->renderScripts(true);

        $this->assertTrue(str_contains($stylesHtml, 'style-custom'));
        $this->assertTrue(str_contains($scriptsHtml, 'script-app'));
    }

    public function testThemePresetManagerApply(): void
    {
        $customizer = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($this->connection));
        $presetManager = new ThemePresetManager($customizer);

        $success = $presetManager->applyPreset('default', 'cyberpunk');
        $this->assertTrue($success === true);

        $css = $customizer->generateCustomCss('default');
        $this->assertTrue(str_contains($css, '#ff007f'));
    }

    public function testThemeHookEngineRendering(): void
    {
        $hookEngine = ThemeHookEngine::getInstance();
        $hookEngine->clear();

        $hookEngine->addHook('before_header', fn () => '<div class="banner">Announcement</div>');

        $html = $hookEngine->renderHook('before_header');
        $this->assertTrue(str_contains($html, 'Announcement'));
    }

    public function testThemePackageInstallerManifestValidation(): void
    {
        $installer = new ThemePackageInstaller();

        $valid = $installer->validateManifest([
            'id' => 'theme_test_theme',
            'name' => 'Test Theme',
            'type' => 'theme',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'provider' => '',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => ['theme_default'], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
            'contributions' => [
                'commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [],
                'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => [],
            ],
            'capabilities' => [],
            'theme' => [
                'apiVersion' => '5.0',
                'slug' => 'test-theme',
                'parent' => 'theme_default',
                'engine' => 'twig',
                'templates' => 'templates',
                'assets' => 'assets',
                'tokens' => 'tokens.json',
                'supports' => [],
                'regions' => [],
                'defaults' => [],
            ],
        ]);
        $invalid = $installer->validateManifest(['author' => 'Unknown']);

        $this->assertTrue($valid === true);
        $this->assertTrue($invalid === false);
    }

    public function testThemeEngineApiController(): void
    {
        $customizer = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($this->connection));
        $presetManager = new ThemePresetManager($customizer);
        $installer = new ThemePackageInstaller();
        $themeManager = new ThemeManager('default');

        $controller = new ThemeEngineApiController($presetManager, $installer, $themeManager);

        $getReq = new Psr7Request('GET', route_path('api.v1.get.theme.presets'));
        $getResp = $controller->presets($getReq);
        $this->assertTrue($getResp->getStatusCode() === 200);

        $applyReq = new Psr7Request('POST', route_path('api.v1.post.theme.presets.apply'), [], json_encode([
            'preset' => 'nord',
            'theme' => 'default',
        ]));
        $applyResp = $controller->applyPreset($applyReq);
        $this->assertTrue($applyResp->getStatusCode() === 200);
    }
}
