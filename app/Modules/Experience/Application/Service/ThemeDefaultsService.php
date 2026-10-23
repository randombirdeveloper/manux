<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\ThemeCustomization;
use App\Exceptions\OptimisticLockException;
use App\Exceptions\ValidationException;

class ThemeDefaultsService
{
    public const SCOPE = 'experience_defaults';
    public const SECTION = 'defaults';
    public const KEY_CONFIG = 'config';

    public const VALID_MODES = ['midnight', 'light', 'dark', 'ocean', 'clean-daylight', 'warm-paper', 'cool-frost', 'zenith-dark', 'slate-dark', 'obsidian', 'daylight'];
    public const VALID_ACCENTS = ['crimson', 'emerald', 'indigo', 'amber', 'cyan', 'blue', 'sky', 'violet', 'teal', 'slate'];
    public const VALID_DENSITIES = ['compact', 'comfortable', 'spacious', 'normal'];
    public const VALID_FONT_SCALES = ['sm', 'md', 'lg', 'small', 'medium', 'large'];
    public const VALID_OPTIMIZATIONS = ['off', 'low', 'medium', 'high', 'auto'];

    private EntityStoreInterface $entityStore;
    private \App\View\Theme\ThemeSettingsSchema $settingsSchema;
    private static ?\WeakMap $cache = null;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
        $themeManager = function_exists('app') && app()->has(\App\View\ThemeManager::class)
            ? app(\App\View\ThemeManager::class)
            : new \App\View\ThemeManager();
        $this->settingsSchema = new \App\View\Theme\ThemeSettingsSchema($themeManager);
    }

    public function getDefaults(string $themeName = 'default', string $tenantId = 'default'): array
    {
        self::$cache ??= new \WeakMap();
        $cacheKey = "{$themeName}:{$tenantId}";
        $storeCache = self::$cache[$this->entityStore] ?? [];
        if (array_key_exists($cacheKey, $storeCache)) {
            return $storeCache[$cacheKey];
        }

        $record = $this->entityStore->findOneBy(ThemeCustomization::class, [
            'theme_name' => $themeName,
            'tenant_id' => $tenantId,
            'scope' => self::SCOPE,
            'section' => self::SECTION,
            'key_name' => self::KEY_CONFIG,
        ]);

        $defaults = array_replace_recursive($this->getInitialDefaults(), $this->settingsSchema->defaults($themeName));

        if ($record instanceof ThemeCustomization && !empty($record->value_text)) {
            $saved = json_decode($record->value_text, true);
            if (is_array($saved)) {
                $defaults = array_replace_recursive($defaults, $saved);
            }
            $defaults['version'] = $record->version;
        }

        $storeCache[$cacheKey] = $defaults;
        self::$cache[$this->entityStore] = $storeCache;

        return $defaults;
    }

    public function saveDefaults(string $themeName, array $payload, string $tenantId = 'default', int $expectedVersion = 1): int
    {
        $validated = $this->validatePayload($payload, $themeName);

        $record = $this->entityStore->findOneBy(ThemeCustomization::class, [
            'theme_name' => $themeName,
            'tenant_id' => $tenantId,
            'scope' => self::SCOPE,
            'section' => self::SECTION,
            'key_name' => self::KEY_CONFIG,
        ]);

        $currentVersion = $record instanceof ThemeCustomization ? $record->version : 1;
        if ($currentVersion !== $expectedVersion) {
            throw OptimisticLockException::forConflict();
        }

        $nextVersion = $expectedVersion + 1;

        if (!$record instanceof ThemeCustomization) {
            $record = new ThemeCustomization();
            $record->theme_name = $themeName;
            $record->tenant_id = $tenantId;
            $record->scope = self::SCOPE;
            $record->section = self::SECTION;
            $record->key_name = self::KEY_CONFIG;
        }

        $merged = array_replace_recursive($this->getDefaults($themeName, $tenantId), $validated);
        unset($merged['version']);

        $record->value_text = (string)json_encode($merged, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $record->version = $nextVersion;
        $record->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($record);
        self::$cache = new \WeakMap();

        return $nextVersion;
    }

    public function validatePayload(array $payload, string $themeName = 'default'): array
    {
        $errors = [];
        $clean = [];

        if (array_key_exists('mode', $payload)) {
            $mode = strtolower(trim((string)$payload['mode']));
            if (!in_array($mode, self::VALID_MODES, true)) {
                $errors['mode'] = [__('validation.in', ['field' => 'mode'])];
            } else {
                $clean['mode'] = $mode;
            }
        }

        if (array_key_exists('accent', $payload)) {
            $accent = strtolower(trim((string)$payload['accent']));
            if ($accent === 'custom' && !empty($payload['custom_accent_hex'])) {
                $accent = strtolower(trim((string)$payload['custom_accent_hex']));
                $payload['accent'] = $accent;
            }
            if (!in_array($accent, self::VALID_ACCENTS, true) && !preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
                $errors['accent'] = [__('validation.in', ['field' => 'accent'])];
            } else {
                $clean['accent'] = $accent;
            }
        }

        if (array_key_exists('density', $payload)) {
            $density = strtolower(trim((string)$payload['density']));
            if (!in_array($density, self::VALID_DENSITIES, true)) {
                $errors['density'] = [__('validation.in', ['field' => 'density'])];
            } else {
                $clean['density'] = $density;
            }
        }

        if (array_key_exists('font_scale', $payload)) {
            $fontScale = strtolower(trim((string)$payload['font_scale']));
            if (!in_array($fontScale, self::VALID_FONT_SCALES, true) && (!is_numeric($fontScale) || (float)$fontScale < 0.7 || (float)$fontScale > 1.5)) {
                $errors['font_scale'] = [__('validation.in', ['field' => 'font_scale'])];
            } else {
                $clean['font_scale'] = $fontScale;
            }
        }

        if (array_key_exists('optimization_default', $payload)) {
            $opt = strtolower(trim((string)$payload['optimization_default']));
            if (!in_array($opt, self::VALID_OPTIMIZATIONS, true)) {
                $errors['optimization_default'] = [__('validation.in', ['field' => 'optimization_default'])];
            } else {
                $clean['optimization_default'] = $opt;
            }
        }

        if (array_key_exists('mode_colors', $payload) && is_array($payload['mode_colors'])) {
            $cleanColors = [];
            foreach ($payload['mode_colors'] as $modeKey => $tokens) {
                if (!in_array($modeKey, self::VALID_MODES, true) || !is_array($tokens)) {
                    continue;
                }
                foreach ($tokens as $tokenKey => $colorVal) {
                    $colorStr = trim((string)$colorVal);
                    if ($this->isValidColor($colorStr)) {
                        $cleanColors[$modeKey][$tokenKey] = $colorStr;
                    } else {
                        $errors["mode_colors.{$modeKey}.{$tokenKey}"] = [__('validation.regex', ['field' => $tokenKey])];
                    }
                }
            }
            if (!empty($cleanColors)) {
                $clean['mode_colors'] = $cleanColors;
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        return array_replace($clean, $this->settingsSchema->validate($themeName, $payload));
    }

    public function isValidColor(string $color): bool
    {
        if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $color)) {
            return true;
        }
        if (preg_match('/^rgba?\(\s*\d+\s*,\s*\d+\s*,\s*\d+(\s*,\s*[\d\.]+\s*)?\)$/i', $color)) {
            return true;
        }
        return false;
    }

    public function getInitialDefaults(): array
    {
        return [
            'mode' => 'dark',
            'accent' => 'crimson',
            'density' => 'comfortable',
            'font_scale' => 'md',
            'optimization_default' => 'off',
            'version' => 1,
            'mode_colors' => $this->getAllBaseTokens(),
        ];
    }

    public function getBaseTokensForMode(string $mode): array
    {
        $all = $this->getAllBaseTokens();
        return $all[$mode] ?? $all['dark'];
    }

    public function getAllBaseTokens(): array
    {
        return [
            'light' => [
                '--color-bg' => '#F5F7FA',
                '--color-surface' => '#FFFFFF',
                '--color-surface-elevated' => '#EEF2F7',
                '--color-border' => '#D5DCE6',
                '--color-surface-hover' => '#E4E9F2',
                '--color-text' => '#172033',
                '--color-text-muted' => '#526176',
            ],
            'dark' => [
                '--color-bg' => '#0D1016',
                '--color-surface' => '#151A23',
                '--color-surface-elevated' => '#1C2330',
                '--color-border' => '#2B3443',
                '--color-surface-hover' => '#222B3B',
                '--color-text' => '#F1F5F9',
                '--color-text-muted' => '#A8B3C5',
            ],
            'midnight' => [
                '--color-bg' => '#020406',
                '--color-surface' => '#06090E',
                '--color-surface-elevated' => '#0B0F16',
                '--color-border' => '#18202C',
                '--color-surface-hover' => '#111722',
                '--color-text' => '#F1F5F9',
                '--color-text-muted' => '#8896AB',
            ],
            'ocean' => [
                '--color-bg' => '#090e1a',
                '--color-surface' => '#0f172a',
                '--color-surface-elevated' => '#131d33',
                '--color-border' => '#1e293b',
                '--color-surface-hover' => '#18233c',
                '--color-text' => '#f1f5f9',
                '--color-text-muted' => '#94a3b8',
            ],
        ];
    }
}
