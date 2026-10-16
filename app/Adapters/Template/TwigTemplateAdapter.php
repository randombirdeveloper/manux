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

    public function __construct(
        ?FilesystemLoader $loader = null,
        ?Environment $twig = null,
        ?string $cachePath = null,
        bool $debug = false,
        bool $sandboxed = true
    ) {
        $this->loader = $loader ?? new FilesystemLoader();
        $this->customMainPaths = $this->loader->getPaths();
        $this->twig = $twig ?? new Environment($this->loader, [
            'cache' => $cachePath ?? false,
            'debug' => $debug,
            'autoescape' => false,
            'strict_variables' => false,
            'auto_reload' => true,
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
        $realPath = realpath($path);
        if ($realPath === false || !is_file($realPath)) {
            throw new \InvalidArgumentException(__('theme.v5.template_missing'));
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
        $validSearch = [];
        $basePaths = [];
        $activePaths = [];

        foreach ($searchPaths as $searchPath) {
            $real = is_string($searchPath) ? realpath($searchPath) : false;
            if ($real === false || !is_dir($real)) {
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

        return $validSearch;
    }

    private function resolveFileTemplateName(string $realPath, array $validSearchPaths): string
    {
        foreach ($validSearchPaths as $searchRoot) {
            $prefix = rtrim($searchRoot, '/\\') . DIRECTORY_SEPARATOR;
            if (str_starts_with($realPath, $prefix)) {
                $relative = str_replace('\\', '/', substr($realPath, strlen($prefix)));
                if ($this->loader->exists($relative)) {
                    $resolvedSource = realpath($this->loader->getSourceContext($relative)->getPath());
                    if ($resolvedSource === $realPath) {
                        return $relative;
                    }
                }
            }
        }

        $dir = dirname($realPath);
        $namespace = '__dir_' . substr(sha1($dir), 0, 12);
        $this->loader->setPaths([$dir], $namespace);
        return '@' . $namespace . '/' . basename($realPath);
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
