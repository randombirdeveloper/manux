<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Http\Controllers\Api\V1\ThemeMarketplaceApiController;
use App\Http\Psr7Request;
use App\View\Theme\ThemeCompiler;
use App\View\Theme\ThemeLicensingEngine;
use App\View\Theme\ThemeMarketplaceClient;
use App\View\ThemeCustomizer;

class ThemeMarketplaceAndCompilerTest extends TestCase
{
    private Connection $connection;

    public function setUp(): void
    {
        $this->connection = new Connection();
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
    }

    public function testThemeMarketplaceClientGetFeatured(): void
    {
        $client = new ThemeMarketplaceClient();
        $themes = $client->getFeaturedThemes();

        $this->assertTrue(!empty($themes));
        $this->assertTrue(isset($themes[0]['slug']));
    }

    public function testThemeLicensingEngineVerification(): void
    {
        $engine = new ThemeLicensingEngine();

        $invalid = $engine->verifyLicense('cyberpunk', 'short_key');
        $this->assertTrue($invalid === false);

        $valid = $engine->verifyLicense('cyberpunk', 'VALID-LICENSE-KEY-123456789');
        $this->assertTrue($valid === true);
        $this->assertTrue($engine->isLicensed('cyberpunk') === true);
    }

    public function testThemeCompilerOutput(): void
    {
        $customizer = new ThemeCustomizer($this->connection);
        $this->assertTrue($customizer->saveCustomization('default', 'colors', 'primary', '#123456'));
        $compiler = new ThemeCompiler($customizer);

        $filePath = $compiler->compileThemeCss('default');
        $this->assertTrue(file_exists($filePath));

        $cssContent = file_get_contents($filePath);
        $this->assertTrue(!empty($cssContent));
    }

    public function testThemeMarketplaceApiControllerEndpoints(): void
    {
        $client = new ThemeMarketplaceClient();
        $engine = new ThemeLicensingEngine();
        $customizer = new ThemeCustomizer($this->connection);
        $compiler = new ThemeCompiler($customizer);

        $controller = new ThemeMarketplaceApiController($client, $engine, $compiler);

        $req = new Psr7Request('GET', '/api/v1/theme/marketplace');
        $resp = $controller->marketplace($req);
        $this->assertTrue($resp->getStatusCode() === 200);

        $verifyReq = new Psr7Request('POST', '/api/v1/theme/license/verify', [], json_encode([
            'theme' => 'cyberpunk',
            'license_key' => 'VALIDSUB-1234567890-XYZ',
        ]));
        $verifyResp = $controller->verifyLicense($verifyReq);
        $this->assertTrue($verifyResp->getStatusCode() === 200);

        $compileReq = new Psr7Request('POST', '/api/v1/theme/compile', [], json_encode([
            'theme' => 'default',
        ]));
        $compileResp = $controller->compile($compileReq);
        $this->assertTrue($compileResp->getStatusCode() === 200);

        $syncReq = new Psr7Request('GET', '/api/v1/theme/live-sync');
        $syncResp = $controller->liveSync($syncReq);
        $this->assertTrue($syncResp->getStatusCode() === 200);
    }
}
