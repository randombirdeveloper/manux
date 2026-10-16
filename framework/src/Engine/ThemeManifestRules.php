<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Engine\Exception\InvalidManifestException;

final class ThemeManifestRules
{
    public static function validate(array $data): void
    {
        $theme = $data['theme'] ?? null;
        if (!is_array($theme)) {
            throw new InvalidManifestException('Theme manifest must contain a theme object.');
        }
        $allowed = [
            'apiVersion', 'slug', 'parent', 'engine', 'templates', 'assets', 'tokens',
            'settingsSchema', 'preview', 'supports', 'regions', 'defaults',
        ];
        foreach (array_keys($theme) as $field) {
            if (!in_array($field, $allowed, true)) {
                throw new InvalidManifestException('Unknown theme manifest field: ' . $field);
            }
        }
        foreach (['apiVersion', 'slug', 'engine', 'templates', 'assets', 'tokens', 'supports', 'regions', 'defaults'] as $field) {
            if (!array_key_exists($field, $theme)) {
                throw new InvalidManifestException('Missing required theme manifest field: ' . $field);
            }
        }
        if (($theme['apiVersion'] ?? null) !== '5.0' || ($theme['engine'] ?? null) !== 'twig') {
            throw new InvalidManifestException('Theme manifest requires apiVersion 5.0 and the twig engine.');
        }
        $slug = (string)($theme['slug'] ?? '');
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $slug) !== 1) {
            throw new InvalidManifestException('Theme slug is invalid.');
        }
        $parent = $theme['parent'] ?? null;
        if ($slug === 'default' && $parent !== null) {
            throw new InvalidManifestException('The default theme cannot have a parent.');
        }
        if ($slug !== 'default' && !in_array($parent, ['default', 'theme_default'], true)) {
            throw new InvalidManifestException('A v5 child theme must inherit from theme_default.');
        }
        if (!empty($data['provider']) || (array)($data['autoload']['psr-4'] ?? []) !== [] || (array)($data['resources']['routes'] ?? []) !== []) {
            throw new InvalidManifestException('Themes cannot register providers, autoload rules, or routes.');
        }
        foreach (['templates', 'assets', 'tokens', 'settingsSchema', 'preview'] as $pathField) {
            if (!isset($theme[$pathField])) {
                continue;
            }
            $path = str_replace('\\', '/', (string)$theme[$pathField]);
            if ($path === '' || str_starts_with($path, '/') || str_contains($path, '../')) {
                throw new InvalidManifestException('Theme resource path is invalid: ' . $pathField);
            }
        }
        if (!is_array($theme['supports']) || !self::containsOnlyStrings($theme['supports'])) {
            throw new InvalidManifestException('Theme supports must be a list of strings.');
        }
        if (!is_array($theme['regions']) || !self::containsOnlyStrings($theme['regions'])) {
            throw new InvalidManifestException('Theme regions must be a list of strings.');
        }
        if (!is_array($theme['defaults'])) {
            throw new InvalidManifestException('Theme defaults must be an object.');
        }
    }

    private static function containsOnlyStrings(array $values): bool
    {
        foreach ($values as $value) {
            if (!is_string($value) || $value === '') {
                return false;
            }
        }
        return true;
    }
}
