<?php

declare(strict_types=1);

namespace App\Adapters\Template;

use App\Adapters\Template\Twig\ManuxExtension;
use Framework\Contracts\TemplateRendererInterface;
use Twig\Environment;
use Twig\Extension\ExtensionInterface;
use Twig\Loader\FilesystemLoader;

final class TwigTemplateAdapter implements TemplateRendererInterface
{
    private FilesystemLoader $loader;
    private Environment $twig;

    public function __construct(
        ?FilesystemLoader $loader = null,
        ?Environment $twig = null,
        ?string $cachePath = null,
        bool $debug = false
    ) {
        $this->loader = $loader ?? new FilesystemLoader();
        $this->twig = $twig ?? new Environment($this->loader, [
            'cache' => $cachePath ?? false,
            'debug' => $debug,
            'autoescape' => 'html',
            'strict_variables' => $debug,
        ]);

        if (!$this->twig->hasExtension(ManuxExtension::class)) {
            $this->twig->addExtension(new ManuxExtension());
        }
    }

    public function render(string $template, array $context = []): string
    {
        $normalized = $this->resolveTemplateName($template);
        return $this->twig->render($normalized, $context);
    }

    public function exists(string $template): bool
    {
        $normalized = $this->resolveTemplateName($template);
        return $this->loader->exists($normalized);
    }

    public function addPath(string $path, ?string $namespace = null): void
    {
        if (!is_dir($path)) {
            return;
        }

        if ($namespace !== null && $namespace !== '') {
            $cleanedNamespace = ltrim($namespace, '@');
            $this->loader->addPath($path, $cleanedNamespace);
        } else {
            $this->loader->addPath($path);
        }
    }

    public function prependPath(string $path, ?string $namespace = null): void
    {
        if (!is_dir($path)) {
            return;
        }

        if ($namespace !== null && $namespace !== '') {
            $cleanedNamespace = ltrim($namespace, '@');
            $this->loader->prependPath($path, $cleanedNamespace);
        } else {
            $this->loader->prependPath($path);
        }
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
