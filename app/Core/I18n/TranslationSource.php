<?php

declare(strict_types=1);

namespace App\Core\I18n;

final class TranslationSource
{
    private string $featureId;
    private string $locale;
    private string $group;
    private ?string $path;
    private array $data;
    private static ?array $diskCache = null;
    private static bool $diskDirty = false;
    private static ?array $dirCache = null;
    private static bool $dirDirty = false;

    public function __construct(
        string $featureId,
        string $locale,
        string $group,
        array $data = [],
        ?string $path = null
    ) {
        $this->featureId = $featureId;
        $this->locale = $locale;
        $this->group = $group;
        $this->data = $data;
        $this->path = $path;
    }

    public function getFeatureId(): string
    {
        return $this->featureId;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getGroup(): string
    {
        return $this->group;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function getData(): array
    {
        if (!empty($this->data) || !is_string($this->path) || $this->path === '') {
            return $this->data;
        }

        $relKey = self::toRelativeBaseKey($this->path);
        if ($relKey !== null) {
            $cache = self::getDiskCache();
            if (isset($cache[$relKey]) && is_array($cache[$relKey])) {
                return $this->data = $cache[$relKey];
            }
        }

        if (is_file($this->path)) {
            if (str_ends_with(strtolower($this->path), '.json')) {
                $decoded = json_decode((string)file_get_contents($this->path), true);
                $this->data = is_array($decoded) ? $decoded : [];
            } else {
                $this->data = (array)\App\Core\ConfigLoader::loadFile($this->path);
            }
            if ($relKey !== null) {
                self::getDiskCache();
                self::$diskCache[$relKey] = $this->data;
                self::schedulePersist();
            }
        }

        return $this->data;
    }

    public static function discoverDirectory(string $featureId, string $baseLangDir): array
    {
        $cacheFile = \App\Core\Path::storage('framework/cache/translation-sources-v2.cache.php');
        if (self::$dirCache === null) {
            self::$dirCache = is_file($cacheFile) ? (array)(\App\Core\FileLoader::load($cacheFile) ?: []) : [];
        }
        $relDir = self::toRelativeBaseKey($baseLangDir);
        $cacheKey = $featureId . ':' . ($relDir ?? str_replace('\\', '/', $baseLangDir));
        if (!isset(self::$dirCache[$cacheKey])) {
            $entries = [];
            foreach (supported_locales() as $locale) {
                $localeDir = $baseLangDir . '/' . $locale;
                if (!is_dir($localeDir)) {
                    continue;
                }
                foreach (glob($localeDir . '/*.php') ?: [] as $file) {
                    $relFile = self::toRelativeBaseKey($file);
                    $entries[] = [$locale, pathinfo($file, PATHINFO_FILENAME), $relFile ?? $file, $relFile !== null];
                }
            }
            self::$dirCache[$cacheKey] = $entries;
            if ($relDir !== null && !self::$dirDirty) {
                self::$dirDirty = true;
                register_shutdown_function(static function () use ($cacheFile): void {
                    if (!self::$dirDirty || self::$dirCache === null) {
                        return;
                    }
                    $cacheDir = \App\Core\Path::storage('framework/cache');
                    if (is_dir($cacheDir) || @mkdir($cacheDir, 0775, true)) {
                        $tmp = $cacheFile . '.' . getmypid() . '.tmp';
                        $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export(self::$dirCache, true) . ";\n";
                        if (@file_put_contents($tmp, $code, LOCK_EX) !== false) {
                            @rename($tmp, $cacheFile);
                        }
                    }
                });
            }
        }
        $sources = [];
        foreach (self::$dirCache[$cacheKey] as $entry) {
            [$locale, $group, $storedPath, $isRelative] = $entry + [null, null, null, false];
            $fullPath = $isRelative ? \App\Core\Path::base((string)$storedPath) : (string)$storedPath;
            $sources[] = new self($featureId, (string)$locale, (string)$group, [], $fullPath);
        }
        return $sources;
    }

    private static function toRelativeBaseKey(string $path): ?string
    {
        $base = rtrim(str_replace('\\', '/', \App\Core\Path::base()), '/') . '/';
        $norm = str_replace('\\', '/', $path);
        return str_starts_with($norm, $base) ? substr($norm, strlen($base)) : null;
    }

    private static function getDiskCache(): array
    {
        if (self::$diskCache !== null) {
            return self::$diskCache;
        }
        $cacheFile = \App\Core\Path::storage('framework/cache/translation-data-v2.cache.php');
        if (is_file($cacheFile)) {
            $loaded = \App\Core\FileLoader::load($cacheFile);
            if (is_array($loaded)) {
                return self::$diskCache = $loaded;
            }
        }
        return self::$diskCache = [];
    }

    private static function schedulePersist(): void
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
            $cacheFile = $cacheDir . '/translation-data-v2.cache.php';
            $tmpFile = $cacheFile . '.' . getmypid() . '.tmp';
            $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export(self::$diskCache, true) . ";\n";
            if (@file_put_contents($tmpFile, $code, LOCK_EX) !== false) {
                @rename($tmpFile, $cacheFile);
            }
        });
    }
}
