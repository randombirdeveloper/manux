<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\View\ThemeManager;

final class ThemeTokenResolver
{
    public function __construct(private readonly ThemeManager $themeManager)
    {
    }

    public function resolve(string $theme, array $tenantOverrides = [], array $userOverrides = [], array $previewOverrides = []): array
    {
        $base = $this->tokens(ThemeManifest::BASE_SLUG);
        $selected = $theme === ThemeManifest::BASE_SLUG ? [] : $this->tokens($theme);
        return array_replace_recursive($base, $selected, $tenantOverrides, $userOverrides, $previewOverrides);
    }

    public function cssVariables(array $tokens): array
    {
        $variables = [];
        $this->flatten($tokens, [], $variables);
        return $variables;
    }

    public function assertValid(array $tokens): void
    {
        $this->cssVariables($tokens);
    }

    private function tokens(string $theme): array
    {
        $manifest = $this->themeManager->getThemeManifest($theme);
        if ($manifest === null) {
            return [];
        }
        $path = $manifest->basePath . DIRECTORY_SEPARATOR . $manifest->tokensPath;
        $tokens = is_file($path) ? json_decode((string)file_get_contents($path), true) : null;
        return is_array($tokens) ? $tokens : [];
    }

    private function flatten(array $values, array $segments, array &$variables): void
    {
        foreach ($values as $key => $value) {
            $key = (string)$key;
            if (preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $key) !== 1) {
                throw new \InvalidArgumentException(__('theme.v5.tokens_invalid'));
            }
            $path = [...$segments, strtolower((string)preg_replace('/(?<!^)[A-Z]/', '-$0', $key))];
            if (is_array($value)) {
                $this->flatten($value, $path, $variables);
                continue;
            }
            if (is_scalar($value)) {
                $value = trim((string)$value);
                if (
                    $value === ''
                    || preg_match('/[\x00-\x1F\x7F\\\\;{}<>]/', $value) === 1
                    || preg_match('/(?:url|expression)\s*\(|@import/i', $value) === 1
                ) {
                    throw new \InvalidArgumentException(__('theme.v5.tokens_invalid'));
                }
                $variables['--theme-' . implode('-', $path)] = $value;
                continue;
            }
            throw new \InvalidArgumentException(__('theme.v5.tokens_invalid'));
        }
    }
}
