<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Core\I18n\TranslationSource;
use App\Core\I18n\TranslationSourceRegistry;
use App\Core\I18n\UniversalCatalog;
use App\Core\I18n\UniversalCatalogInterface;
use App\Core\I18n\UniversalSource;
use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\Extension\TranslationContribution;

final class AppTranslationInstaller implements ContributionInstallerInterface
{
    private readonly TranslationSourceRegistry $registry;
    private readonly UniversalCatalogInterface $universalCatalog;

    public function __construct(
        ?TranslationSourceRegistry $registry = null,
        ?UniversalCatalogInterface $universalCatalog = null
    ) {
        $this->registry = $registry ?? TranslationSourceRegistry::getDefaultInstance();
        $this->universalCatalog = $universalCatalog ?? UniversalCatalog::getDefaultInstance();
    }

    public function install(string $extensionId, array $contributions): void
    {
        if ($this->universalCatalog instanceof UniversalCatalog) {
            $this->universalCatalog->markExtensionInitialized();
        }
        foreach ($contributions as $contribution) {
            if ($contribution instanceof TranslationSource) {
                $this->registry->registerSource($contribution);
                continue;
            }
            if ($contribution instanceof UniversalSource) {
                $this->universalCatalog->registerSource($contribution);
                continue;
            }
            if ($contribution instanceof TranslationContribution) {
                $this->registerContribution($extensionId, $contribution);
            }
        }
    }

    public function uninstall(string $extensionId): void
    {
        $this->registry->unregisterFeature($extensionId);
        $this->universalCatalog->unregisterFeature($extensionId);
    }

    private static array $memoryCache = [];
    private static ?array $diskCache = null;
    private static bool $diskDirty = false;

    private function registerContribution(string $extensionId, TranslationContribution $contribution): void
    {
        $discovered = $this->discoverContributionFiles($contribution->getPath(), $contribution->getLocale());
        foreach ($discovered as $locale => $entries) {
            foreach ($entries as [$group, $file]) {
                if ($locale === 'universal') {
                    $this->universalCatalog->registerSource(new UniversalSource($extensionId, $group, [], $file));
                    continue;
                }
                $this->registry->registerSource(new TranslationSource($extensionId, (string)$locale, $group, [], $file));
            }
        }
    }

    public static function discoverModuleFiles(string $baseDir, array $locales): array
    {
        $cacheKey = $baseDir . '|' . implode(',', $locales);
        if (isset(self::$memoryCache[$cacheKey])) {
            return self::$memoryCache[$cacheKey];
        }

        $dirMtime = (int)@filemtime($baseDir);
        foreach ($locales as $locale) {
            $dirMtime += (int)@filemtime($baseDir . '/' . $locale);
        }

        $disk = self::getDiskCache();
        if (
            $dirMtime > 0
            && isset($disk[$cacheKey])
            && ($disk[$cacheKey]['mtime'] ?? 0) === $dirMtime
            && is_array($disk[$cacheKey]['files'] ?? null)
        ) {
            return self::$memoryCache[$cacheKey] = $disk[$cacheKey]['files'];
        }

        $discovered = [];
        foreach ($locales as $locale) {
            $dir = $baseDir . '/' . $locale;
            if (!is_dir($dir)) {
                continue;
            }
            $files = glob($dir . '/*.php') ?: [];
            foreach ($files as $file) {
                $discovered[$locale][] = [pathinfo($file, PATHINFO_FILENAME), $file];
            }
        }

        if ($dirMtime > 0) {
            self::$diskCache[$cacheKey] = ['mtime' => $dirMtime, 'files' => $discovered];
            self::schedulePersistDiskCache();
        }

        return self::$memoryCache[$cacheKey] = $discovered;
    }

    private function discoverContributionFiles(string $basePath, string $localeFilter): array
    {
        $cacheKey = $basePath . '|' . $localeFilter;
        if (isset(self::$memoryCache[$cacheKey])) {
            return self::$memoryCache[$cacheKey];
        }

        $baseMtime = (int)@filemtime($basePath);
        if ($baseMtime === 0 && !is_dir($basePath)) {
            return self::$memoryCache[$cacheKey] = [];
        }

        $disk = self::getDiskCache();
        if (
            $baseMtime > 0
            && isset($disk[$cacheKey])
            && ($disk[$cacheKey]['base_mtime'] ?? 0) === $baseMtime
            && is_array($disk[$cacheKey]['locale_mtimes'] ?? null)
            && is_array($disk[$cacheKey]['files'] ?? null)
        ) {
            $mtimesMatch = true;
            foreach ($disk[$cacheKey]['locale_mtimes'] as $locDir => $expectedMtime) {
                if ((int)@filemtime((string)$locDir) !== (int)$expectedMtime) {
                    $mtimesMatch = false;
                    break;
                }
            }
            if ($mtimesMatch) {
                return self::$memoryCache[$cacheKey] = $disk[$cacheKey]['files'];
            }
        }

        $locales = $localeFilter === '*'
            ? $this->discoverLocales($basePath)
            : [$localeFilter];

        $discovered = [];
        $localeMtimes = [];
        foreach ($locales as $locale) {
            $directory = rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . $locale;
            $localeMtimes[$directory] = (int)@filemtime($directory);
            $files = array_merge(
                glob($directory . DIRECTORY_SEPARATOR . '*.php') ?: [],
                glob($directory . DIRECTORY_SEPARATOR . '*.json') ?: []
            );
            sort($files);
            foreach ($files as $file) {
                $discovered[$locale][] = [pathinfo($file, PATHINFO_FILENAME), $file];
            }
        }

        if ($baseMtime > 0) {
            self::$diskCache[$cacheKey] = [
                'base_mtime' => $baseMtime,
                'locale_mtimes' => $localeMtimes,
                'files' => $discovered,
            ];
            self::schedulePersistDiskCache();
        }

        return self::$memoryCache[$cacheKey] = $discovered;
    }

    private function discoverLocales(string $directory): array
    {
        if (!is_dir($directory)) {
            return [];
        }
        $locales = [];
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..' && is_dir($directory . DIRECTORY_SEPARATOR . $entry)) {
                $locales[] = $entry;
            }
        }
        sort($locales);
        return $locales;
    }

    private static function getDiskCache(): array
    {
        if (self::$diskCache !== null) {
            return self::$diskCache;
        }
        $cacheFile = \App\Core\Path::storage('framework/cache/translation-files.cache.php');
        if (is_file($cacheFile)) {
            $loaded = \App\Core\FileLoader::load($cacheFile);
            if (is_array($loaded)) {
                return self::$diskCache = $loaded;
            }
        }
        return self::$diskCache = [];
    }

    private static function schedulePersistDiskCache(): void
    {
        if (self::$diskDirty) {
            return;
        }
        self::$diskDirty = true;
        register_shutdown_function(static function (): void {
            if (!self::$diskDirty || self::$diskCache === null) {
                return;
            }
            $cacheDir = \App\Core\Path::storage('framework/cache');
            if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0775, true) && !is_dir($cacheDir)) {
                return;
            }
            $cacheFile = $cacheDir . '/translation-files.cache.php';
            $tmpFile = $cacheFile . '.' . getmypid() . '.tmp';
            $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export(self::$diskCache, true) . ";\n";
            if (@file_put_contents($tmpFile, $code, LOCK_EX) !== false) {
                @rename($tmpFile, $cacheFile);
            }
        });
    }
}
