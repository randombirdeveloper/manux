<?php

declare(strict_types=1);

namespace Framework\Engine;

final class ExtensionAutoloader
{
    private static ?self $instance = null;
    private static bool $registered = false;

    private array $prefixes = [];
    private ?string $cachePath = null;

    public function __construct(?string $cachePath = null)
    {
        $this->cachePath = $cachePath;
        $this->loadFromCache();
    }

    public static function getInstance(?string $cachePath = null): self
    {
        if (self::$instance === null) {
            self::$instance = new self($cachePath);
            self::$instance->register();
        }
        return self::$instance;
    }

    public function register(): void
    {
        if (!self::$registered) {
            spl_autoload_register([$this, 'loadClass'], true, false);
            self::$registered = true;
        }
    }

    public function unregister(): void
    {
        if (self::$registered) {
            spl_autoload_unregister([$this, 'loadClass']);
            self::$registered = false;
        }
    }

    public function addPsr4(string $prefix, string $baseDir, string $packageRoot): bool
    {
        $normalizedPrefix = trim($prefix, '\\') . '\\';
        $trimmedBase = trim($baseDir, '/\\');
        if (str_contains($baseDir, '..') || str_contains($packageRoot, '..')) {
            $realPackageRoot = realpath($packageRoot) ?: $packageRoot;
            $targetDir = rtrim($packageRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $trimmedBase;
            $realTargetDir = realpath($targetDir) ?: $targetDir;
            if (!str_starts_with($realTargetDir, $realPackageRoot)) {
                return false;
            }
        } else {
            $realPackageRoot = rtrim($packageRoot, '/\\');
            $realTargetDir = $trimmedBase === '' ? $realPackageRoot : $realPackageRoot . DIRECTORY_SEPARATOR . $trimmedBase;
        }

        if (isset($this->prefixes[$normalizedPrefix]) && $this->prefixes[$normalizedPrefix] !== $realTargetDir) {
            return false;
        }

        $this->prefixes[$normalizedPrefix] = $realTargetDir;
        return true;
    }

    public function loadClass(string $class): void
    {
        $normalizedClass = ltrim($class, '\\');

        foreach ($this->prefixes as $prefix => $baseDir) {
            if (str_starts_with($normalizedClass, $prefix)) {
                $relativeClass = substr($normalizedClass, strlen($prefix));
                $file = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

                if (file_exists($file)) {
                    require_once $file;
                    return;
                }
            }
        }
    }

    public function getPrefixes(): array
    {
        return $this->prefixes;
    }

    public function persistCache(): void
    {
        if ($this->cachePath === null) {
            return;
        }

        try {
            $dir = dirname($this->cachePath);
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }

            $content = '<?php' . PHP_EOL . PHP_EOL . 'declare(strict_types=1);' . PHP_EOL . PHP_EOL . 'return ' . var_export($this->prefixes, true) . ';' . PHP_EOL;
            $tmp = $this->cachePath . '.' . bin2hex(random_bytes(6)) . '.tmp';
            if (@file_put_contents($tmp, $content, LOCK_EX) !== false) {
                @chmod($tmp, 0666);
                if (@rename($tmp, $this->cachePath)) {
                    @chmod($this->cachePath, 0666);
                } else if (file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
        } catch (\Throwable) {
            if (isset($tmp) && file_exists($tmp)) {
                @unlink($tmp);
            }
        }
    }

    public function removePsr4(string $prefix): void
    {
        $normalizedPrefix = trim($prefix, '\\') . '\\';
        unset($this->prefixes[$normalizedPrefix]);
    }

    public function clearCache(): void
    {
        if ($this->cachePath !== null && file_exists($this->cachePath)) {
            @unlink($this->cachePath);
        }
    }

    private function loadFromCache(): void
    {
        if ($this->cachePath !== null && file_exists($this->cachePath)) {
            $cached = @include $this->cachePath;
            if (is_array($cached)) {
                $this->prefixes = array_merge($this->prefixes, $cached);
            }
        }
    }
}
