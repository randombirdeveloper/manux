<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Security\PathSanitizer;

final class ThemeCascadeResolver
{
    public function __construct(
        private readonly ThemeManifestRepository $repository
    ) {
    }

    public function resolveHierarchy(ThemeManifest $activeTheme, ThemeManifest $baseTheme): array
    {
        $chain = [$activeTheme];
        $visited = [$activeTheme->slug => true];
        $cursor = $activeTheme;

        while ($cursor->parent !== null && !isset($visited[$cursor->parent])) {
            $visited[$cursor->parent] = true;
            $parentManifest = $this->repository->getManifest($cursor->parent);
            if ($parentManifest === null) {
                break;
            }
            $chain[] = $parentManifest;
            $cursor = $parentManifest;
        }

        if (!isset($visited[$baseTheme->slug])) {
            $chain[] = $baseTheme;
        }

        return $chain;
    }

    public function resolveTemplate(string $template, ThemeContext $context): string
    {
        $safeTemplate = PathSanitizer::sanitizePath($template);
        if ($this->isSystemTemplate($safeTemplate)) {
            foreach ([$context->baseTheme->templateDirectory(), $context->baseTheme->basePath] as $directory) {
                foreach (['twig', 'php'] as $extension) {
                    $path = "{$directory}/{$safeTemplate}.{$extension}";
                    if (is_file($path)) {
                        return $path;
                    }
                }
            }
            return $context->baseTheme->templateDirectory() . "/{$safeTemplate}.twig";
        }

        foreach ($context->templateDirectories() as $directory) {
            $twigPath = "{$directory}/{$safeTemplate}.twig";
            if (is_file($twigPath)) {
                return $twigPath;
            }
            if (str_starts_with($directory, $context->baseTheme->basePath)) {
                $phpPath = "{$directory}/{$safeTemplate}.php";
                if (is_file($phpPath)) {
                    return $phpPath;
                }
            }
        }

        return $context->baseTheme->templateDirectory() . "/{$safeTemplate}.twig";
    }

    public function resolvePluginTemplate(
        string $pluginId,
        string $relativeView,
        string $fullView,
        string $sourceDirectory,
        string $activeTheme,
        ?string $parentTheme
    ): ?string {
        $safeRelative = PathSanitizer::sanitizePath($relativeView);
        $safeView = PathSanitizer::sanitizePath($fullView);
        $systemView = str_starts_with($safeRelative, 'admin/') || str_starts_with($safeView, 'admin/');
        $activeDirectory = $this->repository->resolveDirectory($activeTheme);

        if ($activeDirectory !== null && !$systemView) {
            foreach ([
                "{$activeDirectory}/templates/plugins/{$pluginId}/{$safeRelative}.twig",
                "{$activeDirectory}/templates/{$safeView}.twig",
            ] as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
            if ($activeTheme === ThemeManifest::BASE_SLUG) {
                foreach ([
                    "{$activeDirectory}/plugins/{$pluginId}/{$safeRelative}.twig",
                    "{$activeDirectory}/{$safeView}.twig",
                    "{$activeDirectory}/plugins/{$pluginId}/{$safeRelative}.php",
                    "{$activeDirectory}/{$safeView}.php",
                ] as $candidate) {
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        if (!$systemView && $parentTheme !== null && $activeTheme !== $parentTheme) {
            $parentDirectory = $this->repository->resolveDirectory($parentTheme);
            if ($parentDirectory !== null) {
                foreach ([
                    "{$parentDirectory}/templates/plugins/{$pluginId}/{$safeRelative}.twig",
                    "{$parentDirectory}/plugins/{$pluginId}/{$safeRelative}.twig",
                    "{$parentDirectory}/plugins/{$pluginId}/{$safeRelative}.php",
                    "{$parentDirectory}/{$safeView}.twig",
                    "{$parentDirectory}/{$safeView}.php",
                ] as $candidate) {
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        foreach ([
            "{$sourceDirectory}/{$safeRelative}.twig",
            "{$sourceDirectory}/{$safeRelative}.php",
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public function isSystemTemplate(string $template): bool
    {
        return str_starts_with($template, 'admin/')
            || str_starts_with($template, 'layouts/admin')
            || str_starts_with($template, 'system/');
    }
}
