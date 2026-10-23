<?php

declare(strict_types=1);

namespace App\View\Theme;

use InvalidArgumentException;

final readonly class ThemeManifest
{
    public const API_VERSION = '5.0';
    public const ENGINE = 'twig';
    public const BASE_SLUG = 'default';
    public const BASE_ID = 'theme_default';

    public function __construct(
        public string $id,
        public string $slug,
        public ?string $parent,
        public string $basePath,
        public string $templatesPath,
        public string $assetsPath,
        public string $tokensPath,
        public ?string $settingsSchemaPath,
        public array $capabilities,
        public array $regions,
        public array $defaults,
        public array $supports = [],
        public string $engine = self::ENGINE
    ) {
    }

    public static function fromDirectory(string $directory): self
    {
        $basePath = rtrim($directory, '/\\');
        $manifestPath = $basePath . DIRECTORY_SEPARATOR . 'extension.json';
        if (!is_file($manifestPath)) {
            throw new InvalidArgumentException(__('theme.v5.manifest_missing'));
        }

        $data = json_decode((string)file_get_contents($manifestPath), true);
        if (!is_array($data)) {
            throw new InvalidArgumentException(__('theme.v5.manifest_invalid'));
        }

        return self::fromArray($data, $basePath);
    }

    public static function fromArray(array $data, string $basePath): self
    {
        $theme = is_array($data['theme'] ?? null) ? $data['theme'] : [];
        self::assertContract($data, $theme);

        $slug = (string)$theme['slug'];
        if ((string)$data['id'] !== 'theme_' . str_replace('-', '_', $slug)) {
            throw new InvalidArgumentException(__('theme.v5.id_invalid'));
        }
        $parent = isset($theme['parent']) && is_string($theme['parent']) && $theme['parent'] !== ''
            ? self::normalizeParent($theme['parent'])
            : null;
        if ($slug !== self::BASE_SLUG && $parent !== self::BASE_SLUG) {
            throw new InvalidArgumentException(__('theme.v5.parent_required'));
        }
        if ($slug === self::BASE_SLUG && $parent !== null) {
            throw new InvalidArgumentException(__('theme.v5.base_parent_forbidden'));
        }

        $templates = self::safeRelativePath((string)($theme['templates'] ?? 'templates'));
        $assets = self::safeRelativePath((string)($theme['assets'] ?? 'assets'));
        $tokens = self::safeRelativePath((string)($theme['tokens'] ?? 'tokens.json'));
        $settingsSchema = isset($theme['settingsSchema']) && is_string($theme['settingsSchema']) && $theme['settingsSchema'] !== ''
            ? self::safeRelativePath($theme['settingsSchema'])
            : null;

        return new self(
            id: (string)$data['id'],
            slug: $slug,
            parent: $parent,
            basePath: rtrim($basePath, '/\\'),
            templatesPath: $templates,
            assetsPath: $assets,
            tokensPath: $tokens,
            settingsSchemaPath: $settingsSchema,
            capabilities: array_values((array)($data['capabilities'] ?? [])),
            regions: array_values((array)($theme['regions'] ?? [])),
            defaults: (array)($theme['defaults'] ?? []),
            supports: array_values((array)($theme['supports'] ?? []))
        );
    }

    public function templateDirectory(): string
    {
        return $this->basePath . DIRECTORY_SEPARATOR . $this->templatesPath;
    }

    public function assetDirectory(): string
    {
        return $this->basePath . DIRECTORY_SEPARATOR . $this->assetsPath;
    }

    public function hasCapability(string $capability): bool
    {
        return in_array($capability, $this->capabilities, true);
    }

    private static function assertContract(array $data, array $theme): void
    {
        if (($data['type'] ?? null) !== 'theme') {
            throw new InvalidArgumentException(__('theme.v5.type_invalid'));
        }
        if (($data['contractVersion'] ?? null) !== '4.0') {
            throw new InvalidArgumentException(__('theme.v5.extension_contract_invalid'));
        }
        if (($theme['apiVersion'] ?? null) !== self::API_VERSION) {
            throw new InvalidArgumentException(__('theme.v5.api_version_invalid'));
        }
        if (($theme['engine'] ?? null) !== self::ENGINE) {
            throw new InvalidArgumentException(__('theme.v5.engine_invalid'));
        }
        if (preg_match('/^[a-z][a-z0-9_]*$/', (string)($data['id'] ?? '')) !== 1) {
            throw new InvalidArgumentException(__('theme.v5.id_invalid'));
        }
        if (preg_match('/^[a-z][a-z0-9_-]*$/', (string)($theme['slug'] ?? '')) !== 1) {
            throw new InvalidArgumentException(__('theme.v5.slug_invalid'));
        }
        if (!empty($data['provider'])) {
            throw new InvalidArgumentException(__('theme.v5.provider_forbidden'));
        }
        if ((array)($data['autoload']['psr-4'] ?? []) !== []) {
            throw new InvalidArgumentException(__('theme.v5.autoload_forbidden'));
        }
        if ((array)($data['resources']['routes'] ?? []) !== []) {
            throw new InvalidArgumentException(__('theme.v5.routes_forbidden'));
        }
    }

    private static function normalizeParent(string $parent): string
    {
        return $parent === self::BASE_ID ? self::BASE_SLUG : $parent;
    }

    private static function safeRelativePath(string $path): string
    {
        $normalized = trim(str_replace('\\', '/', $path), '/');
        if ($normalized === '' || str_contains($normalized, '../') || $normalized === '..') {
            throw new InvalidArgumentException(__('theme.v5.path_invalid'));
        }
        return $normalized;
    }
}
