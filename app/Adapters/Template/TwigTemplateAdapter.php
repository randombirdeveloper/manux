<?php

declare(strict_types=1);

namespace App\Adapters\Template;

use App\Adapters\Template\Twig\ManuxExtension;
use App\Adapters\Template\Twig\ThemeSecurityPolicy;
use Framework\Contracts\TemplateRendererInterface;
use Twig\Environment;
use Twig\Extension\ExtensionInterface;
use Twig\Extension\SandboxExtension;
use Twig\Loader\FilesystemLoader;

final class TwigTemplateAdapter implements TemplateRendererInterface
{
    private FilesystemLoader $loader;
    private Environment $twig;
    private array $customMainPaths = [];
    private ?string $lastSyncedSignature = null;
    private array $lastValidSearchPaths = [];
    private array $registeredDirNamespaces = [];
    private array $resolvedFileTemplateCache = [];
    private static array $realPathCache = [];

    public function __construct(
        ?FilesystemLoader $loader = null,
        ?Environment $twig = null,
        ?string $cachePath = null,
        bool $debug = false,
        bool $sandboxed = true
    ) {
        $this->loader = $loader ?? new FilesystemLoader();
        $this->customMainPaths = $this->loader->getPaths();

        $resolvedCache = $cachePath;
        if ($resolvedCache === null && (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production') !== 'testing' && class_exists(\App\Core\Path::class)) {
            $defaultCacheDir = \App\Core\Path::storage('framework/views/twig');
            if ((is_dir($defaultCacheDir) || @mkdir($defaultCacheDir, 0777, true)) && is_writable($defaultCacheDir)) {
                $resolvedCache = $defaultCacheDir;
            } else {
                $uid = function_exists('posix_geteuid') ? (string)posix_geteuid() : (string)getmyuid();
                $fallbackCacheDir = \App\Core\Path::storage('framework/twig_' . $uid);
                if ((is_dir($fallbackCacheDir) || @mkdir($fallbackCacheDir, 0777, true)) && is_writable($fallbackCacheDir)) {
                    @chmod($fallbackCacheDir, 0777);
                    $resolvedCache = $fallbackCacheDir;
                }
            }
        }

        $this->twig = $twig ?? new Environment($this->loader, [
            'cache' => ($resolvedCache !== null && $resolvedCache !== '') ? $resolvedCache : false,
            'debug' => $debug,
            'autoescape' => false,
            'strict_variables' => false,
            'auto_reload' => $debug,
        ]);
        $this->twig->addGlobal('PHP_EOL', PHP_EOL);
        $this->twig->addGlobal('PHP_URL_PATH', PHP_URL_PATH);
        $this->twig->addGlobal('PHP_URL_QUERY', PHP_URL_QUERY);
        $this->twig->addGlobal('PHP_URL_HOST', PHP_URL_HOST);
        $this->twig->addGlobal('PHP_URL_SCHEME', PHP_URL_SCHEME);
        $this->twig->addGlobal('PHP_INT_MAX', PHP_INT_MAX);

        if (!$this->twig->hasExtension(ManuxExtension::class)) {
            $this->twig->addExtension(new ManuxExtension());
        }
        if ($sandboxed && !$this->twig->hasExtension(SandboxExtension::class)) {
            $this->twig->addExtension(new SandboxExtension(new ThemeSecurityPolicy(), true));
        }
    }

    public function render(string $template, array $context = []): string
    {
        $normalized = $this->resolveTemplateName($template);
        if (class_exists(\App\View\Composers\ViewContextComposer::class)) {
            $context = \App\View\Composers\ViewContextComposer::compose($normalized, $context);
        }
        return $this->twig->render($normalized, $context);
    }

    public function exists(string $template): bool
    {
        $normalized = $this->resolveTemplateName($template);
        return $this->loader->exists($normalized);
    }

    public function renderFile(string $path, array $context = [], array $searchPaths = []): string
    {
        $realPath = self::$realPathCache[$path] ?? null;
        if ($realPath === null) {
            $resolved = realpath($path);
            if ($resolved === false || !is_file($resolved)) {
                throw new \InvalidArgumentException(__('theme.v5.template_missing'));
            }
            $realPath = self::$realPathCache[$path] = $resolved;
        }

        if (class_exists(\App\View\Composers\ViewContextComposer::class)) {
            $context = \App\View\Composers\ViewContextComposer::compose($realPath, $context);
        }

        $validSearchPaths = $this->syncSearchPaths($searchPaths);
        $templateName = $this->resolveFileTemplateName($realPath, $validSearchPaths);
        return $this->twig->render($templateName, $context);
    }

    public function addPath(string $path, ?string $namespace = null): void
    {
        if (!is_dir($path)) {
            return;
        }

        $real = realpath($path) ?: $path;
        $this->lastSyncedSignature = null;
        $this->resolvedFileTemplateCache = [];
        if ($namespace !== null && $namespace !== '') {
            $cleanedNamespace = ltrim($namespace, '@');
            $this->loader->addPath($real, $cleanedNamespace);
        } else {
            if (!in_array($real, $this->customMainPaths, true)) {
                $this->customMainPaths[] = $real;
            }
            $this->loader->addPath($real);
        }
    }

    public function prependPath(string $path, ?string $namespace = null): void
    {
        if (!is_dir($path)) {
            return;
        }

        $real = realpath($path) ?: $path;
        $this->lastSyncedSignature = null;
        $this->resolvedFileTemplateCache = [];
        if ($namespace !== null && $namespace !== '') {
            $cleanedNamespace = ltrim($namespace, '@');
            $this->loader->prependPath($real, $cleanedNamespace);
        } else {
            array_unshift($this->customMainPaths, $real);
            $this->customMainPaths = array_values(array_unique($this->customMainPaths));
            $this->loader->prependPath($real);
        }
    }

    private function syncSearchPaths(array $searchPaths): array
    {
        $signature = implode("\0", $searchPaths) . "\0|\0" . implode("\0", $this->customMainPaths);
        if ($this->lastSyncedSignature === $signature) {
            return $this->lastValidSearchPaths;
        }

        $validSearch = [];
        $basePaths = [];
        $activePaths = [];

        foreach ($searchPaths as $searchPath) {
            if (!is_string($searchPath)) {
                continue;
            }
            $real = self::$realPathCache[$searchPath] ??= (is_dir($searchPath) ? (realpath($searchPath) ?: false) : false);
            if ($real === false) {
                continue;
            }
            if (!in_array($real, $validSearch, true)) {
                $validSearch[] = $real;
            }
            $dirName = basename($real);
            $parentName = basename(dirname($real));
            $isBase = ($dirName === 'default') || ($dirName === 'templates' && $parentName === 'default');
            if ($isBase) {
                $basePaths[] = $real;
            } else {
                $activePaths[] = $real;
            }
            if ($dirName === 'templates' && preg_match('/^[a-zA-Z0-9_-]+$/', $parentName) === 1) {
                $slugNs = 'theme_' . str_replace('-', '_', $parentName);
                $this->loader->setPaths([$real], $slugNs);
            }
        }

        $mainPaths = array_values(array_unique(array_merge($validSearch, $this->customMainPaths)));
        $this->loader->setPaths($mainPaths);

        if ($activePaths !== []) {
            $this->loader->setPaths($activePaths, 'theme');
        } elseif ($basePaths !== []) {
            $this->loader->setPaths($basePaths, 'theme');
        }

        if ($basePaths !== []) {
            $this->loader->setPaths($basePaths, 'theme_base');
            $this->loader->setPaths($basePaths, 'base');
            $this->loader->setPaths($basePaths, 'parent');
        }

        $this->lastSyncedSignature = $signature;
        $this->lastValidSearchPaths = $validSearch;

        return $validSearch;
    }

    private function resolveFileTemplateName(string $realPath, array $validSearchPaths): string
    {
        $cacheKey = ($this->lastSyncedSignature ?? '') . "\0" . $realPath;
        if (isset($this->resolvedFileTemplateCache[$cacheKey])) {
            return $this->resolvedFileTemplateCache[$cacheKey];
        }

        foreach ($validSearchPaths as $searchRoot) {
            $prefix = rtrim($searchRoot, '/\\') . DIRECTORY_SEPARATOR;
            if (str_starts_with($realPath, $prefix)) {
                $relative = str_replace('\\', '/', substr($realPath, strlen($prefix)));
                $rootNs = '__root_' . substr(sha1($searchRoot), 0, 12);
                if (($this->registeredDirNamespaces[$rootNs] ?? null) !== $searchRoot) {
                    $this->loader->setPaths([$searchRoot], $rootNs);
                    $this->registeredDirNamespaces[$rootNs] = $searchRoot;
                }
                return $this->resolvedFileTemplateCache[$cacheKey] = '@' . $rootNs . '/' . $relative;
            }
        }

        $dir = dirname($realPath);
        $namespace = '__dir_' . substr(sha1($dir), 0, 12);
        if (($this->registeredDirNamespaces[$namespace] ?? null) !== $dir) {
            $this->loader->setPaths([$dir], $namespace);
            $this->registeredDirNamespaces[$namespace] = $dir;
        }
        return $this->resolvedFileTemplateCache[$cacheKey] = '@' . $namespace . '/' . basename($realPath);
    }

    public function addGlobal(string $key, mixed $value): void
    {
        $this->twig->addGlobal($key, $value);
    }

    public function addExtension(ExtensionInterface $extension): void
    {
        $this->twig->addExtension($extension);
    }

    public function getTwig(): Environment
    {
        return $this->twig;
    }

    public function getLoader(): FilesystemLoader
    {
        return $this->loader;
    }

    private function resolveTemplateName(string $template): string
    {
        if (str_contains($template, '::')) {
            $parts = explode('::', $template, 2);
            $template = '@' . ltrim($parts[0], '@') . '/' . $parts[1];
        }

        if ($this->loader->exists($template)) {
            return $template;
        }

        if (!str_ends_with($template, '.twig')) {
            $twigName = $template . '.twig';
            if ($this->loader->exists($twigName)) {
                return $twigName;
            }
        }

        return str_ends_with($template, '.twig') ? $template : $template . '.twig';
    }
}
