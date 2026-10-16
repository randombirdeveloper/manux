<?php

declare(strict_types=1);

namespace Tests\Integration\Experience;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Exceptions\OptimisticLockException;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Application\Service\ThemeDefaultsService;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseUserThemePreferenceRepository;
use App\Services\ThemeResolutionService;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class ThemeDefaultsServiceTest extends TestCase
{
    private Connection $connection;
    private EntityManager $entityManager;
    private ThemeDefaultsService $defaultsService;
    private ThemeResolutionService $resolutionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
        $this->entityManager = new EntityManager($this->connection);
        $this->defaultsService = new ThemeDefaultsService($this->entityManager);
        $userPrefs = new DatabaseUserThemePreferenceRepository($this->entityManager);
        $this->resolutionService = new ThemeResolutionService(
            themeManager: new ThemeManager(),
            themeCustomizer: new ThemeCustomizer(),
            userPrefs: $userPrefs,
            themeDefaultsService: $this->defaultsService
        );

        $_COOKIE = [];
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_COOKIE = [];
        $_SESSION = [];
        parent::tearDown();
    }

    public function testGetDefaultsReturnsInitialWhenNotSaved(): void
    {
        $defaults = $this->defaultsService->getDefaults('default', 'default');

        self::assertSame('dark', $defaults['mode']);
        self::assertSame('#eb1536', $defaults['accent']);
        self::assertSame('comfortable', $defaults['density']);
        self::assertSame('md', $defaults['font_scale']);
        self::assertSame('off', $defaults['optimization_default']);
        self::assertSame(1, $defaults['version']);
        self::assertIsArray($defaults['mode_colors']);
    }

    public function testSaveDefaultsAndRetrieve(): void
    {
        $payload = [
            'mode' => 'ocean',
            'accent' => '#3b82f6',
            'density' => 'compact',
            'font_scale' => 'lg',
            'optimization_default' => 'medium',
        ];

        $nextVersion = $this->defaultsService->saveDefaults('default', $payload, 'default', 1);
        self::assertSame(2, $nextVersion);

        $saved = $this->defaultsService->getDefaults('default', 'default');
        self::assertSame('ocean', $saved['mode']);
        self::assertSame('#3b82f6', $saved['accent']);
        self::assertSame('compact', $saved['density']);
        self::assertSame('lg', $saved['font_scale']);
        self::assertSame('medium', $saved['optimization_default']);
        self::assertSame(2, $saved['version']);
    }

    public function testSaveDefaultsOptimisticLockConflict(): void
    {
        $payload = ['mode' => 'midnight'];
        $this->defaultsService->saveDefaults('default', $payload, 'default', 1);

        $this->expectException(OptimisticLockException::class);
        $this->defaultsService->saveDefaults('default', ['mode' => 'light'], 'default', 1);
    }

    public function testValidationFailsForInvalidMode(): void
    {
        $this->expectException(ValidationException::class);
        $this->defaultsService->saveDefaults('default', ['mode' => 'invalid_mode'], 'default', 1);
    }

    public function testValidationFailsForInvalidAccent(): void
    {
        $this->expectException(ValidationException::class);
        $this->defaultsService->saveDefaults('default', ['accent' => 'not-a-color-or-preset'], 'default', 1);
    }

    public function testValidationFailsForInvalidDensity(): void
    {
        $this->expectException(ValidationException::class);
        $this->defaultsService->saveDefaults('default', ['density' => 'super-wide'], 'default', 1);
    }

    public function testResolutionServiceUsesSiteDefaultsWhenNoUserPref(): void
    {
        self::assertSame('dark', $this->resolutionService->resolveMode());
        self::assertSame('#eb1536', $this->resolutionService->resolveAccent());

        $this->defaultsService->saveDefaults('default', [
            'mode' => 'midnight',
            'accent' => 'cyan',
        ], 'default', 1);

        self::assertSame('midnight', $this->resolutionService->resolveMode());
        self::assertSame('cyan', $this->resolutionService->resolveAccent());
    }
}
