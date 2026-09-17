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
use App\Application\Data\HttpResponse;
use Tests\Fixtures\HttpClientFake;
use Tests\Fixtures\LicenseVerifierFake;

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
        $httpClient = new HttpClientFake(new HttpResponse(200, (string)json_encode([
            'themes' => [['slug' => 'nordic', 'name' => 'Nordic', 'version' => '1.0.0']],
        ])));
        $client = new ThemeMarketplaceClient('https://marketplace.example.test', $httpClient, true);
        $themes = $client->getFeaturedThemes();

        $this->assertTrue(!empty($themes));
        $this->assertTrue(isset($themes[0]['slug']));
    }

    public function testThemeMarketplaceAndLicensingAreExplicitlyDisabledWithoutProviders(): void
    {
        $httpClient = new HttpClientFake(new HttpResponse(500, ''));
        $client = new ThemeMarketplaceClient('', $httpClient, false);
        $engine = new ThemeLicensingEngine();

        self::assertFalse($client->isEnabled());
        self::assertFalse($engine->isEnabled());
        self::assertFalse($engine->verifyLicense('theme', 'license'));
    }

    public function testThemeLicensingEngineVerification(): void
    {
        $disabledEngine = new ThemeLicensingEngine(null, new LicenseVerifierFake(false));

        $invalid = $disabledEngine->verifyLicense('cyberpunk', 'short_key');
        $this->assertTrue($invalid === false);

        $engine = new ThemeLicensingEngine(null, new LicenseVerifierFake(true));
        $valid = $engine->verifyLicense('cyberpunk', 'VALID-LICENSE-KEY-123456789');
        $this->assertTrue($valid === true);
        $this->assertTrue($engine->isLicensed('cyberpunk') === true);
    }

    public function testThemeCompilerOutput(): void
    {
        $customizer = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($this->connection));
        $this->assertTrue($customizer->saveCustomization('default', 'colors', 'primary', '#123456'));
        $compiler = new ThemeCompiler($customizer);

        $filePath = $compiler->compileThemeCss('default');
        $this->assertTrue(file_exists($filePath));

        $cssContent = file_get_contents($filePath);
        $this->assertTrue(!empty($cssContent));
    }

    public function testThemeMarketplaceApiControllerEndpoints(): void
    {
        $httpClient = new HttpClientFake(new HttpResponse(200, (string)json_encode([
            'themes' => [['slug' => 'nordic', 'name' => 'Nordic', 'version' => '1.0.0']],
        ])));
        $client = new ThemeMarketplaceClient('https://marketplace.example.test', $httpClient, true);
        $engine = new ThemeLicensingEngine(null, new LicenseVerifierFake(true));
        $customizer = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($this->connection));
        $compiler = new ThemeCompiler($customizer);

        $controller = new ThemeMarketplaceApiController($client, $engine, $compiler);

        $req = new Psr7Request('GET', route_path('api.v1.get.theme.marketplace'));
        $resp = $controller->marketplace($req);
        $this->assertTrue($resp->getStatusCode() === 200);

        $verifyReq = new Psr7Request('POST', route_path('api.v1.post.theme.license.verify'), [], json_encode([
            'theme' => 'cyberpunk',
            'license_key' => 'VALIDSUB-1234567890-XYZ',
        ]));
        $verifyResp = $controller->verifyLicense($verifyReq);
        $this->assertTrue($verifyResp->getStatusCode() === 200);

        $compileReq = new Psr7Request('POST', route_path('api.v1.post.theme.compile'), [], json_encode([
            'theme' => 'default',
        ]));
        $compileResp = $controller->compile($compileReq);
        $this->assertTrue($compileResp->getStatusCode() === 200);

        $syncReq = new Psr7Request('GET', route_path('api.v1.get.theme.live.sync'));
        $syncResp = $controller->liveSync($syncReq);
        $this->assertTrue($syncResp->getStatusCode() === 200);
    }
}
