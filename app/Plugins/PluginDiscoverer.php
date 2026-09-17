<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Path;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

final class PluginDiscoverer
{
    private static ?self $instance = null;

    private array $searchDirectories = [];

    public function __construct(array $searchDirectories = [])
    {
        if (empty($searchDirectories)) {
            $this->searchDirectories = [
                Path::app('Plugins'),
                Path::base('plugins'),
            ];
        } else {
            $this->searchDirectories = $searchDirectories;
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public function getCachePath(): string
    {
        return Path::storage('framework/cache/plugins.cache.php');
    }

    public function discoverPluginClasses(): array
    {
        $cachePath = $this->getCachePath();
        if (file_exists($cachePath)) {
            $cached = \App\Core\ConfigLoader::loadFile($cachePath);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $classes = [];
        foreach ($this->searchDirectories as $directory) {
            if (!is_dir($directory)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (!$file->isFile() || !str_ends_with($file->getFilename(), 'Plugin.php')) {
                    continue;
                }

                $path = $file->getPathname();
                $className = $this->resolveClassNameFromFile($path);
                if ($className === null || !class_exists($className)) {
                    continue;
                }

                $reflection = new ReflectionClass($className);
                if ($reflection->isAbstract() || $reflection->isInterface() || $reflection->isTrait()) {
                    continue;
                }

                if ($reflection->implementsInterface(PluginInterface::class)) {
                    $classes[$className] = $className;
                }
            }
        }

        return array_values($classes);
    }

    public function discoverPlugins(): array
    {
        $classes = $this->discoverPluginClasses();
        $instances = [];

        foreach ($classes as $class) {
            if (class_exists($class)) {
                $instances[] = new $class();
            }
        }

        return $instances;
    }

    public function compileCache(?string $cachePath = null): int
    {
        $path = $cachePath ?? $this->getCachePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $classes = $this->discoverPluginClasses();
        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($classes, true) . ";\n";
        file_put_contents($path, $content, LOCK_EX);

        return count($classes);
    }

    public function clearCache(?string $cachePath = null): bool
    {
        $path = $cachePath ?? $this->getCachePath();
        if (file_exists($path)) {
            return unlink($path);
        }

        return false;
    }

    private function resolveClassNameFromFile(string $filePath): ?string
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            return null;
        }

        $tokens = token_get_all($content);
        $namespace = '';
        $className = '';
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            if ($tokens[$i][0] === T_NAMESPACE) {
                $i += 2;
                while ($i < $count && (is_array($tokens[$i]) && in_array($tokens[$i][0], [T_STRING, T_NAME_QUALIFIED, T_NS_SEPARATOR], true))) {
                    $namespace .= $tokens[$i][1];
                    $i++;
                }
            }

            if ($tokens[$i][0] === T_CLASS) {
                for ($j = $i + 1; $j < $count; $j++) {
                    if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                        $className = $tokens[$j][1];
                        break;
                    }
                }
                break;
            }
        }

        if ($className === '') {
            return null;
        }

        return $namespace === '' ? $className : $namespace . '\\' . $className;
    }
}
