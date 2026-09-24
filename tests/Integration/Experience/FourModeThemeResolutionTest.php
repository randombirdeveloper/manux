<?php

declare(strict_types=1);

namespace Tests\Integration\Experience;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\UserThemePreferenceApiController;
use App\Http\Psr7Request;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseUserThemePreferenceRepository;
use App\Services\ThemeResolutionService;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class FourModeThemeResolutionTest extends TestCase
{
    private Connection $connection;
    private EntityManager $entityManager;
    private DatabaseUserThemePreferenceRepository $prefRepo;
    private ThemeManager $themeManager;
    private ThemeCustomizer $themeCustomizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
        $this->entityManager = new EntityManager($this->connection);
        $this->prefRepo = new DatabaseUserThemePreferenceRepository($this->entityManager);
        $this->themeManager = new ThemeManager();
        $this->themeCustomizer = new ThemeCustomizer();

        $_COOKIE = [];
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_COOKIE = [];
        $_SESSION = [];
        parent::tearDown();
    }

    public function testResolveModeDefaultsToDark(): void
    {
        $service = new ThemeResolutionService(
            themeManager: $this->themeManager,
            themeCustomizer: $this->themeCustomizer,
            userPrefs: $this->prefRepo
        );

        $this->assertSame('dark', $service->resolveMode());
    }

    public function testResolveModeWithMidnightCookie(): void
    {
        $_COOKIE['theme_mode'] = 'midnight';

        $service = new ThemeResolutionService(
            themeManager: $this->themeManager,
            themeCustomizer: $this->themeCustomizer,
            userPrefs: $this->prefRepo
        );

        $this->assertSame('midnight', $service->resolveMode());
    }

    public function testResolveModeWithOceanCookie(): void
    {
        $_COOKIE['theme_mode'] = 'ocean';

        $service = new ThemeResolutionService(
            themeManager: $this->themeManager,
            themeCustomizer: $this->themeCustomizer,
            userPrefs: $this->prefRepo
        );

        $this->assertSame('ocean', $service->resolveMode());
    }

    public function testResolveModeWithUserPreferences(): void
    {
        $user = new User();
        $user->username = 'themetester';
        $user->email = 'themetester@example.com';
        $user->password_hash = password_hash('secret123', PASSWORD_DEFAULT);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->prefRepo->savePreferences((int)$user->id, ['mode' => 'ocean'], 'default', 'default');

        $service = new ThemeResolutionService(
            themeManager: $this->themeManager,
            themeCustomizer: $this->themeCustomizer,
            userPrefs: $this->prefRepo
        );

        $this->assertSame('ocean', $service->resolveMode('default', (int)$user->id));
    }

    public function testApiControllerAcceptsMidnightAndOcean(): void
    {
        $user = new User();
        $user->username = 'themetester2';
        $user->email = 'themetester2@example.com';
        $user->password_hash = password_hash('secret123', PASSWORD_DEFAULT);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $_SESSION['user_id'] = (int)$user->id;

        $controller = new UserThemePreferenceApiController(
            preferences: $this->prefRepo,
            themeManager: $this->themeManager,
            themeCustomizer: $this->themeCustomizer
        );

        $requestMidnight = new Psr7Request('PUT', '/api/v1/user/theme/preferences', [
            'Content-Type' => 'application/json',
        ], json_encode([
            'preferences' => ['mode' => 'midnight']
        ]));

        $responseMidnight = $controller->updatePreferences($requestMidnight);
        $this->assertSame(200, $responseMidnight->getStatusCode());

        $requestOcean = new Psr7Request('PUT', '/api/v1/user/theme/preferences', [
            'Content-Type' => 'application/json',
        ], json_encode([
            'preferences' => ['mode' => 'ocean']
        ]));

        $responseOcean = $controller->updatePreferences($requestOcean);
        $this->assertSame(200, $responseOcean->getStatusCode());
    }
}
