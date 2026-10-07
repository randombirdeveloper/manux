<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Exceptions\ForbiddenException;
use App\Exceptions\ValidationException;
use App\Http\Controllers\Api\V1\TranslationOverrideApiController;
use App\Http\Controllers\Api\V1\UserThemePreferenceApiController;
use App\Http\Psr7Request;
use App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class ExperienceApiControllersTest extends TestCase
{
    private UserThemePreferenceRepositoryInterface $prefRepo;
    private TranslationOverrideRepositoryInterface $transRepo;
    private ThemeManager $themeManager;
    private ThemeCustomizer $themeCustomizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prefRepo = new class () implements UserThemePreferenceRepositoryInterface {
            public array $saved = [];

            public function getPreferences(int $userId, string $tenantId = 'default', string $themeName = 'default'): array
            {
                return $this->saved[$userId] ?? ['mode' => 'dark'];
            }

            public function savePreferences(int $userId, array $preferences, string $tenantId = 'default', string $themeName = 'default'): bool
            {
                $this->saved[$userId] = array_merge($this->saved[$userId] ?? [], $preferences);
                return true;
            }

            public function resetPreferences(int $userId, string $tenantId = 'default', string $themeName = 'default'): bool
            {
                unset($this->saved[$userId]);
                return true;
            }
        };

        $this->transRepo = new class () implements TranslationOverrideRepositoryInterface {
            public array $overrides = [];

            public function getOverrides(string $locale, string $themeName = 'default', string $tenantId = 'default'): array
            {
                return $this->overrides[$locale] ?? [];
            }

            public function getOverride(string $locale, string $key, string $themeName = 'default', string $tenantId = 'default'): ?string
            {
                return $this->overrides[$locale][$key] ?? null;
            }

            public function saveOverride(string $locale, string $key, string $value, string $themeName = 'default', string $tenantId = 'default', ?int $userId = null): bool
            {
                $this->overrides[$locale][$key] = $value;
                return true;
            }

            public function deleteOverride(string $locale, string $key, string $themeName = 'default', string $tenantId = 'default'): bool
            {
                unset($this->overrides[$locale][$key]);
                return true;
            }

            public function resetOverrides(string $themeName = 'default', string $tenantId = 'default', ?string $locale = null): bool
            {
                if ($locale !== null) {
                    unset($this->overrides[$locale]);
                } else {
                    $this->overrides = [];
                }
                return true;
            }
        };

        $this->themeManager = new ThemeManager();
        $this->themeCustomizer = new ThemeCustomizer();
    }

    public function testUserThemePreferenceApiControllerUpdateAndGet(): void
    {
        $controller = new UserThemePreferenceApiController(
            $this->prefRepo,
            $this->themeManager,
            $this->themeCustomizer
        );

        $request = (new Psr7Request('POST', route_path('api.v1.put.user.theme.preferences')))
            ->withAttribute('auth_user_id', 42)
            ->withParsedBody([
                'preferences' => [
                    'mode' => 'light',
                    'density' => 'compact',
                    'font_scale' => 'sm',
                    'sidebar_position' => 'left',
                    'avatar_visible' => true,
                    'postbit_orientation' => 'horizontal',
                ],
            ]);

        $response = $controller->updatePreferences($request);
        $this->assertSame(200, $response->getStatusCode());

        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertSame('light', $data['data']['preferences']['mode']);

        $getRequest = (new Psr7Request('GET', route_path('api.v1.put.user.theme.preferences')))
            ->withAttribute('auth_user_id', 42);
        $getResponse = $controller->getPreferences($getRequest);
        $this->assertSame(200, $getResponse->getStatusCode());
    }

    public function testUserThemePreferenceApiControllerRejectsInvalidMode(): void
    {
        $this->expectException(ValidationException::class);

        $controller = new UserThemePreferenceApiController(
            $this->prefRepo,
            $this->themeManager,
            $this->themeCustomizer
        );

        $request = (new Psr7Request('POST', route_path('api.v1.put.user.theme.preferences')))
            ->withAttribute('auth_user_id', 42)
            ->withParsedBody([
                'preferences' => [
                    'mode' => 'invalid_neon_mode',
                ],
            ]);

        $controller->updatePreferences($request);
    }

    public function testUserThemePreferenceApiControllerSavesAccentAndPostbitLayoutAlias(): void
    {
        $controller = new UserThemePreferenceApiController(
            $this->prefRepo,
            $this->themeManager,
            $this->themeCustomizer
        );

        $request = (new Psr7Request('POST', route_path('api.v1.put.user.theme.preferences')))
            ->withAttribute('auth_user_id', 42)
            ->withParsedBody([
                'preferences' => [
                    'accent' => 'emerald',
                    'postbit_layout' => 'horizontal',
                ],
            ]);

        $response = $controller->updatePreferences($request);
        $this->assertSame(200, $response->getStatusCode());

        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertSame('emerald', $data['data']['preferences']['accent']);
        $this->assertSame('horizontal', $data['data']['preferences']['postbit_orientation']);
    }

    public function testUserThemePreferenceApiControllerRejectsInvalidAccent(): void
    {
        $this->expectException(ValidationException::class);

        $controller = new UserThemePreferenceApiController(
            $this->prefRepo,
            $this->themeManager,
            $this->themeCustomizer
        );

        $request = (new Psr7Request('POST', route_path('api.v1.put.user.theme.preferences')))
            ->withAttribute('auth_user_id', 42)
            ->withParsedBody([
                'preferences' => [
                    'accent' => 'invalid_neon_pink',
                ],
            ]);

        $controller->updatePreferences($request);
    }

    public function testTranslationOverrideApiControllerStoreAndGet(): void
    {
        $controller = new TranslationOverrideApiController(
            $this->transRepo,
            $this->themeManager
        );

        $request = (new Psr7Request('POST', route_path('api.v1.post.translations.overrides')))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody([
                'locale' => 'en',
                'translation_key' => 'custom.welcome_message',
                'value_text' => 'Welcome to our modern community!',
            ]);

        $response = $controller->store($request);
        $this->assertSame(200, $response->getStatusCode());

        $getRequest = (new Psr7Request('GET', route_path('api.v1.post.translations.overrides') . '?locale=en'));
        $getResponse = $controller->index($getRequest);
        $data = json_decode((string)$getResponse->getBody(), true);

        $this->assertSame('Welcome to our modern community!', $data['data']['overrides']['custom.welcome_message']);
    }

    public function testTranslationOverrideApiControllerRejectsUnsupportedLocale(): void
    {
        $this->expectException(ValidationException::class);

        $controller = new TranslationOverrideApiController(
            $this->transRepo,
            $this->themeManager
        );

        $request = (new Psr7Request('POST', route_path('api.v1.post.translations.overrides')))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody([
                'locale' => 'xx_INVALID',
                'translation_key' => 'test.key',
                'value_text' => 'Value',
            ]);

        $controller->store($request);
    }
}
