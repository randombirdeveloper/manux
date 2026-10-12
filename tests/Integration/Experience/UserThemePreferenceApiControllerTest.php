<?php

declare(strict_types=1);

namespace Tests\Integration\Experience;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Api\V1\UserThemePreferenceApiController;
use App\Http\Psr7Request;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseUserThemePreferenceRepository;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class UserThemePreferenceApiControllerTest extends TestCase
{
    private Connection $connection;
    private EntityManager $entityManager;
    private DatabaseUserThemePreferenceRepository $repository;
    private UserThemePreferenceApiController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
        $this->entityManager = new EntityManager($this->connection);
        $this->repository = new DatabaseUserThemePreferenceRepository($this->entityManager);

        $themeManager = new ThemeManager('default');
        $themeCustomizer = new ThemeCustomizer();

        $this->controller = new UserThemePreferenceApiController(
            $this->repository,
            $themeManager,
            $themeCustomizer
        );

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
        $_SESSION['user_id'] = 42;
    }

    public function testUpdatePreferencesPreservesExplicitNullForLayoutMode(): void
    {
        $setupRequest = new Psr7Request('PUT', '/api/v1/user/theme-preferences', [], (string)json_encode([
            'theme' => 'default',
            'layout_mode' => 'sidebar',
            'mode' => 'dark',
        ]));
        $this->controller->updatePreferences($setupRequest);

        $nullRequest = new Psr7Request('PUT', '/api/v1/user/theme-preferences', [], (string)json_encode([
            'theme' => 'default',
            'layout_mode' => null,
        ]));
        $response = $this->controller->updatePreferences($nullRequest);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertArrayNotHasKey('layout_mode', $body['data']['preferences']);
        self::assertSame('dark', $body['data']['preferences']['mode']);
    }

    public function testUpdatePreferencesUsesSpecifiedThemeInsteadOfDefault(): void
    {
        $request = new Psr7Request('PUT', '/api/v1/user/theme-preferences', [], (string)json_encode([
            'theme' => 'custom',
            'mode' => 'midnight',
            'accent' => 'cyan',
        ]));
        $response = $this->controller->updatePreferences($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame('custom', $body['data']['theme']);
        self::assertSame('midnight', $body['data']['preferences']['mode']);
        self::assertSame('cyan', $body['data']['preferences']['accent']);

        $defaultPrefs = $this->repository->getPreferences(42, 'default', 'default');
        self::assertEmpty($defaultPrefs);
    }

    public function testGuestUserReceives401OnPreferencesUpdate(): void
    {
        unset($_SESSION['user_id']);

        $request = new Psr7Request('PUT', '/api/v1/user/theme-preferences', [], (string)json_encode([
            'mode' => 'dark',
        ]));
        $response = $this->controller->updatePreferences($request);

        self::assertSame(401, $response->getStatusCode());
    }

    public function testGuestUserReceives401OnPreferencesGet(): void
    {
        unset($_SESSION['user_id']);

        $request = new Psr7Request('GET', '/api/v1/user/theme-preferences');
        $response = $this->controller->getPreferences($request);

        self::assertSame(401, $response->getStatusCode());
    }

    public function testUpdatePreferencesSavesFontPreset(): void
    {
        $request = new Psr7Request('PUT', '/api/v1/user/theme-preferences', [], (string)json_encode([
            'theme' => 'default',
            'font_preset' => 'jakarta',
        ]));
        $response = $this->controller->updatePreferences($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame('jakarta', $body['data']['preferences']['font_preset']);

        $prefs = $this->repository->getPreferences(42, 'default', 'default');
        self::assertSame('jakarta', $prefs['font_preset']);
    }
}
