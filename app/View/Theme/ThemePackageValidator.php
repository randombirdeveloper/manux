<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Security\ExtensionSigner;
use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ThemePackageValidator
{
    private const ALLOWED_EXTENSIONS = [
        'twig', 'json', 'css', 'js', 'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif',
        'woff', 'woff2', 'ttf', 'otf', 'ico', 'txt', 'md', 'map',
    ];

    public function __construct(
        private readonly ?ThemeContractRegistry $contracts = null,
        private readonly ?ExtensionSigner $signer = null
    ) {
    }

    public function validateDirectory(string $directory, bool $requireFiles = true): ThemeManifest
    {
        $manifest = ThemeManifest::fromDirectory($directory);
        $this->assertAllowedFiles($directory);
        if ($requireFiles) {
            $this->assertDeclaredFiles($manifest);
            $this->assertOverrides($manifest);
        }
        $this->assertScriptPolicy($manifest);
        return $manifest;
    }

    public function diagnoseMigration(string $directory): array
    {
        $issues = [];
        $basePath = rtrim($directory, '/\\');
        if (is_file($basePath . DIRECTORY_SEPARATOR . 'theme.json')) {
            $issues[] = (string)__('theme.v5.migration_legacy_manifest');
        }
        $manifestPath = $basePath . DIRECTORY_SEPARATOR . 'extension.json';
        if (!is_file($manifestPath)) {
            $issues[] = (string)__('theme.v5.manifest_missing');
        } else {
            $data = json_decode((string)file_get_contents($manifestPath), true);
            $theme = is_array($data) && is_array($data['theme'] ?? null) ? $data['theme'] : [];
            if (($theme['apiVersion'] ?? null) !== ThemeManifest::API_VERSION) {
                $issues[] = (string)__('theme.v5.api_version_invalid');
            }
            if (($theme['engine'] ?? null) !== ThemeManifest::ENGINE) {
                $issues[] = (string)__('theme.v5.engine_invalid');
            }
        }
        if (is_dir($basePath)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($basePath));
            foreach ($iterator as $file) {
                if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
                    $issues[] = (string)__('theme.v5.migration_php_templates', ['file' => $file->getFilename()]);
                }
            }
        }
        return array_values(array_unique($issues));
    }

    private function assertAllowedFiles(string $directory): void
    {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        foreach ($iterator as $file) {
            if ($file->isLink()) {
                throw new InvalidArgumentException(__('theme.v5.file_type_forbidden', ['file' => $file->getFilename()]));
            }
            if (!$file->isFile()) {
                continue;
            }
            $extension = strtolower($file->getExtension());
            if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                throw new InvalidArgumentException(__('theme.v5.file_type_forbidden', ['file' => $file->getFilename()]));
            }
        }
    }

    private function assertDeclaredFiles(ThemeManifest $manifest): void
    {
        $tokensPath = $manifest->basePath . DIRECTORY_SEPARATOR . $manifest->tokensPath;
        if (!is_file($tokensPath)) {
            throw new InvalidArgumentException(__('theme.v5.tokens_missing'));
        }
        $tokens = json_decode((string)file_get_contents($tokensPath), true);
        if (!is_array($tokens)) {
            throw new InvalidArgumentException(__('theme.v5.tokens_invalid'));
        }
        (new ThemeTokenResolver(new \App\View\ThemeManager()))->assertValid($tokens);
        if ($manifest->settingsSchemaPath !== null) {
            $schemaPath = $manifest->basePath . DIRECTORY_SEPARATOR . $manifest->settingsSchemaPath;
            $schema = is_file($schemaPath) ? json_decode((string)file_get_contents($schemaPath), true) : null;
            if (!is_array($schema)) {
                throw new InvalidArgumentException(__('theme.v5.settings_schema_invalid'));
            }
            ThemeSettingsSchema::assertSchema($schema);
        }
        $data = json_decode((string)file_get_contents($manifest->basePath . '/extension.json'), true);
        foreach ((array)($data['resources']['assets'] ?? []) as $asset) {
            if (!is_array($asset) || !is_string($asset['path'] ?? null)) {
                throw new InvalidArgumentException(__('theme.v5.file_type_forbidden', ['file' => 'resources.assets']));
            }
            $path = trim(str_replace('\\', '/', $asset['path']), '/');
            if ($path === '' || str_contains($path, '../') || !str_starts_with($path, $manifest->assetsPath . '/')) {
                throw new InvalidArgumentException(__('theme.v5.file_type_forbidden', ['file' => $path]));
            }
            $absolute = realpath($manifest->basePath . DIRECTORY_SEPARATOR . $path);
            $assetRoot = realpath($manifest->assetDirectory());
            if ($absolute === false || $assetRoot === false || !is_file($absolute) || !str_starts_with($absolute, $assetRoot . DIRECTORY_SEPARATOR)) {
                throw new InvalidArgumentException(__('theme.v5.file_type_forbidden', ['file' => $path]));
            }
        }
    }

    private function assertOverrides(ThemeManifest $manifest): void
    {
        if ($this->contracts === null || !is_dir($manifest->templateDirectory())) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($manifest->templateDirectory()));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'twig') {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($manifest->templateDirectory()) + 1));
            $templateId = substr($relative, 0, -5);
            if (!$this->contracts->allows($templateId)) {
                throw new InvalidArgumentException(__('theme.v5.override_unknown', ['template' => $templateId]));
            }
        }
    }

    private function assertScriptPolicy(ThemeManifest $manifest): void
    {
        $hasScripts = $manifest->hasCapability('theme.scripts') || $this->directoryContainsJavaScript($manifest->assetDirectory());
        if (!$hasScripts) {
            return;
        }
        if (!$manifest->hasCapability('theme.scripts')) {
            throw new InvalidArgumentException(__('theme.v5.script_capability_missing'));
        }
        $data = json_decode((string)file_get_contents($manifest->basePath . '/extension.json'), true);
        $declaredScripts = array_filter((array)($data['resources']['assets'] ?? []), static fn (mixed $asset): bool => is_array($asset) && str_ends_with((string)($asset['path'] ?? ''), '.js'));
        if ($declaredScripts === []) {
            throw new InvalidArgumentException(__('theme.v5.script_capability_missing'));
        }
        $signer = $this->signer ?? new ExtensionSigner();
        if (!is_array($data) || !$signer->verifyPackage($manifest->basePath, $data)) {
            throw new InvalidArgumentException(__('theme.v5.script_signature_required'));
        }
    }

    private function directoryContainsJavaScript(string $directory): bool
    {
        if (!is_dir($directory)) {
            return false;
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'js') {
                return true;
            }
        }
        return false;
    }
}
