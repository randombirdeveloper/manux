<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Path;

final class ReleaseValidateCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'release:validate';
    }

    public function getDescription(): string
    {
        return __('cli.release_validate_desc');
    }

    public function execute(array $args): int
    {
        $manifestPath = Path::base('release/manifest.json');
        $packageJsonPath = Path::base('package.json');
        $changelogPath = Path::base('CHANGELOG.md');

        if (!file_exists($manifestPath)) {
            echo __('cli.error_line', ['message' => __('cli.release_missing_manifest')]) . PHP_EOL;
            return 1;
        }

        $manifestContent = file_get_contents($manifestPath);
        $manifest = json_decode((string)$manifestContent, true);
        if (!is_array($manifest)) {
            echo __('cli.error_line', ['message' => __('cli.release_invalid_manifest')]) . PHP_EOL;
            return 1;
        }

        $version = (string)($manifest['version'] ?? '');
        if ($version === '' || preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+(-[a-zA-Z0-9.]+)?$/', $version) !== 1) {
            echo __('cli.error_line', ['message' => __('cli.release_invalid_semver', ['version' => $version])]) . PHP_EOL;
            return 1;
        }

        if (file_exists($packageJsonPath)) {
            $pkg = json_decode((string)file_get_contents($packageJsonPath), true);
            $pkgVersion = (string)($pkg['version'] ?? '');
            if ($pkgVersion !== $version) {
                echo __('cli.error_line', ['message' => __('cli.release_pkg_mismatch', ['pkg' => $pkgVersion, 'manifest' => $version])]) . PHP_EOL;
                return 1;
            }
        }

        if (file_exists($changelogPath)) {
            $changelog = (string)file_get_contents($changelogPath);
            if (!str_contains($changelog, $version)) {
                echo __('cli.error_line', ['message' => __('cli.release_changelog_missing', ['version' => $version])]) . PHP_EOL;
                return 1;
            }
        }

        $themes = (array)($manifest['themes'] ?? []);
        foreach ($themes as $themeName => $expectedThemeVersion) {
            $themeManifestPath = Path::themes($themeName . '/extension.json');
            if (!file_exists($themeManifestPath)) {
                echo __('cli.error_line', ['message' => __('cli.release_theme_missing', ['theme' => $themeName])]) . PHP_EOL;
                return 1;
            }
            $themeData = json_decode((string)file_get_contents($themeManifestPath), true);
            $actualThemeVer = (string)($themeData['version'] ?? '');
            if ($actualThemeVer !== $expectedThemeVersion) {
                echo __('cli.error_line', ['message' => __('cli.release_theme_mismatch', ['theme' => $themeName, 'expected' => $expectedThemeVersion, 'actual' => $actualThemeVer])]) . PHP_EOL;
                return 1;
            }
        }

        $officialExtensions = (array)($manifest['officialExtensions'] ?? []);
        foreach ($officialExtensions as $extId => $expectedExtVersion) {
            $extManifestPath = Path::base("extensions/official/{$extId}/extension.json");
            if (!file_exists($extManifestPath)) {
                echo __('cli.error_line', ['message' => __('cli.release_ext_missing', ['ext' => $extId])]) . PHP_EOL;
                return 1;
            }
            $extData = json_decode((string)file_get_contents($extManifestPath), true);
            $actualExtVer = (string)($extData['version'] ?? '');
            if ($actualExtVer !== $expectedExtVersion) {
                echo __('cli.error_line', ['message' => __('cli.release_ext_mismatch', ['ext' => $extId, 'expected' => $expectedExtVersion, 'actual' => $actualExtVer])]) . PHP_EOL;
                return 1;
            }
        }

        echo __('cli.output_line', ['prefix' => __('cli.status_ok'), 'message' => __('cli.release_validate_success', ['version' => $version, 'channel' => (string)($manifest['releaseChannel'] ?? 'stable')])]) . PHP_EOL;
        return 0;
    }
}
