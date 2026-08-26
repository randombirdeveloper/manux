<?php

declare(strict_types=1);

namespace Tests\Unit;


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

        assert(!empty($path));
        assert(file_exists($path));
    }

    public function testThemeAssetEnqueuerRendering(): void
    {
        $enqueuer = ThemeAssetEnqueuer::getInstance();
        $enqueuer->clear();

        $enqueuer->enqueueStyle('custom', '/themes/default/assets/css/style.css');
        $enqueuer->enqueueScript('app', '/themes/default/assets/js/core/app.js');

        $stylesHtml = $enqueuer->renderStyles();
        $scriptsHtml = $enqueuer->renderScripts(true);

        assert(str_contains($stylesHtml, 'style-custom'));
        assert(str_contains($scriptsHtml, 'script-app'));
    }

    public function testThemePresetManagerApply(): void
    {
        $customizer = new ThemeCustomizer($this->connection);
        $presetManager = new ThemePresetManager($customizer);

        $success = $presetManager->applyPreset('default', 'cyberpunk');
        assert($success === true);

        $css = $customizer->generateCustomCss('default');
        assert(str_contains($css, '#ff007f'));
    }

    public function testThemeHookEngineRendering(): void
    {
        $hookEngine = ThemeHookEngine::getInstance();
        $hookEngine->clear();

        $hookEngine->addHook('before_header', fn() => '<div class="banner">Announcement</div>');

        $html = $hookEngine->renderHook('before_header');
        assert(str_contains($html, 'Announcement'));
    }

    public function testThemePackageInstallerManifestValidation(): void
    {
        $installer = new ThemePackageInstaller();

        $valid = $installer->validateManifest(['name' => 'Test Theme', 'version' => '1.0.0']);
        $invalid = $installer->validateManifest(['author' => 'Unknown']);

        assert($valid === true);
        assert($invalid === false);
    }

    public function testThemeEngineApiController(): void
    {
        $customizer = new ThemeCustomizer($this->connection);
        $presetManager = new ThemePresetManager($customizer);
        $installer = new ThemePackageInstaller();
        $themeManager = new ThemeManager('default');

        $controller = new ThemeEngineApiController($presetManager, $installer, $themeManager);

        $getReq = new Psr7Request('GET', '/api/v1/theme/presets');
        $getResp = $controller->presets($getReq);
        assert($getResp->getStatusCode() === 200);

        $applyReq = new Psr7Request('POST', '/api/v1/theme/presets/apply', [], json_encode([
            'preset' => 'nord',
            'theme' => 'default',
        ]));
        $applyResp = $controller->applyPreset($applyReq);
        assert($applyResp->getStatusCode() === 200);
    }
}
