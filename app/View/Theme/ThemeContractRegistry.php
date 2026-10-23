<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\View\Components\ComponentRegistry;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ThemeContractRegistry
{
    private ?array $templateIds = null;
    private ?array $contracts = null;

    public function __construct(
        private readonly string $baseThemePath,
        private readonly ?array $extensionRoots = null,
        private readonly bool $includeRegisteredComponents = true
    ) {
    }

    public function templateIds(): array
    {
        if ($this->templateIds !== null) {
            return $this->templateIds;
        }

        $ids = [];
        foreach ([$this->baseThemePath . '/templates', $this->baseThemePath] as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
            foreach ($iterator as $file) {
                if (!$file->isFile() || !in_array($file->getExtension(), ['php', 'twig'], true)) {
                    continue;
                }
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                $templateId = preg_replace('/\.(php|twig)$/', '', $relative);
                if (!is_string($templateId) || str_starts_with($templateId, 'admin/') || str_starts_with($templateId, 'layouts/admin')) {
                    continue;
                }
                $ids[] = $templateId;
            }
        }

        if ($this->includeRegisteredComponents) {
            foreach ($this->componentTemplateIds() as $templateId) {
                $ids[] = $templateId;
            }
        }

        foreach ($this->pluginTemplateIds() as $templateId) {
            $ids[] = $templateId;
        }

        $this->templateIds = array_values(array_unique(array_filter($ids, 'is_string')));
        sort($this->templateIds);
        return $this->templateIds;
    }

    public function contracts(): array
    {
        if ($this->contracts !== null) {
            return $this->contracts;
        }

        $contracts = [];
        foreach ($this->templateIds() as $templateId) {
            $contracts[$templateId] = $this->buildContract($templateId);
        }

        return $this->contracts = $contracts;
    }

    public function get(string $templateId): ?TemplateContract
    {
        $normalized = trim(str_replace('\\', '/', $templateId), '/');
        return $this->contracts()[$normalized] ?? null;
    }

    public function sampleData(string $templateId): array
    {
        return $this->get($templateId)?->sampleData ?? [];
    }

    public function allows(string $templateId): bool
    {
        $normalized = trim(str_replace('\\', '/', $templateId), '/');
        return in_array($normalized, $this->templateIds(), true);
    }

    private function componentTemplateIds(): array
    {
        $ids = [
            'components/alert',
            'components/content/alert',
            'components/card',
            'components/content/card',
            'components/hero',
            'components/content/hero',
            'components/header',
            'components/forum/header',
            'components/footer',
            'components/forum/footer',
            'components/breadcrumb',
            'components/forum/breadcrumb',
            'components/category-header',
            'components/forum/category-header',
            'components/category-list',
            'components/forum/category-list',
            'components/thread-header',
            'components/forum/thread-header',
            'components/thread-list',
            'components/forum/thread-list',
            'components/thread-sidebar',
            'components/forum/thread-sidebar',
            'components/last-topics',
            'components/forum/last-topics',
            'components/pinned-threads',
            'components/forum/pinned-threads',
            'components/post-list',
            'components/forum/post-list',
            'components/reply-editor',
            'components/forum/reply-editor',
            'components/rich-editor',
            'components/forum/rich-editor',
            'components/forum-stats',
            'components/forum/forum-stats',
            'components/forum-sidebar',
            'components/forum/forum-sidebar',
            'components/announcement',
            'components/forum/announcement',
            'components/active-members',
            'components/forum/active-members',
            'components/search-box',
            'components/forum/search-box',
            'components/poll-widget',
            'components/forum/poll-widget',
            'components/leaderboard',
            'components/forum/leaderboard',
            'components/workspace-split',
            'components/forum/workspace-split',
            'components/bento-strip',
            'components/forum/bento-strip',
            'components/workspace-portal',
            'components/forum/workspace-portal',
        ];
        $registry = ComponentRegistry::getInstance();
        foreach ($registry->allContracts() as $name => $contract) {
            $cleanName = ltrim((string)$name, '/');
            $ids[] = 'components/' . $cleanName;
            if ($contract->category !== '' && !str_contains($cleanName, '/')) {
                $ids[] = 'components/' . ltrim($contract->category, '/') . '/' . $cleanName;
            }
            if (is_string($contract->templateId) && $contract->templateId !== '') {
                $ids[] = ltrim($contract->templateId, '/');
            }
        }
        foreach ($registry->all() as $name => $component) {
            $cleanName = ltrim((string)$name, '/');
            $ids[] = 'components/' . $cleanName;
            if ($component->getCategory() !== '' && !str_contains($cleanName, '/')) {
                $ids[] = 'components/' . ltrim($component->getCategory(), '/') . '/' . $cleanName;
            }
        }
        return $ids;
    }

    private function pluginTemplateIds(): array
    {
        $roots = $this->extensionRoots ?? [
            \App\Core\Path::app('Plugins'),
            \App\Core\Path::base('extensions/local'),
            \App\Core\Path::base('extensions/installed'),
        ];
        $contracts = [];
        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->getFilename() !== 'extension.json') {
                    continue;
                }
                $data = json_decode((string)file_get_contents($file->getPathname()), true);
                $extensionId = is_array($data) ? (string)($data['id'] ?? '') : '';
                if ($extensionId === '' || ($data['type'] ?? null) === 'theme') {
                    continue;
                }
                $extensionPath = dirname($file->getPathname());
                foreach ((array)($data['resources']['views'] ?? []) as $resource) {
                    if (!is_array($resource) || !is_string($resource['path'] ?? null)) {
                        continue;
                    }
                    $viewRoot = $extensionPath . DIRECTORY_SEPARATOR . trim(str_replace('\\', '/', $resource['path']), '/');
                    if (!is_dir($viewRoot)) {
                        continue;
                    }
                    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewRoot));
                    foreach ($views as $view) {
                        if (!$view->isFile() || !in_array(strtolower($view->getExtension()), ['php', 'twig'], true)) {
                            continue;
                        }
                        $relative = str_replace('\\', '/', substr($view->getPathname(), strlen($viewRoot) + 1));
                        $relative = (string)preg_replace('/\.(php|twig)$/', '', $relative);
                        if (!str_starts_with($relative, 'admin/')) {
                            $contracts[] = 'plugins/' . $extensionId . '/' . $relative;
                        }
                    }
                }
            }
        }
        return $contracts;
    }

    private function buildContract(string $templateId): TemplateContract
    {
        $scope = match (true) {
            str_starts_with($templateId, 'auth/') || str_starts_with($templateId, 'layouts/auth') => 'auth',
            str_starts_with($templateId, 'errors/') => 'error',
            str_starts_with($templateId, 'maintenance/') => 'maintenance',
            str_starts_with($templateId, 'moderation/') || str_starts_with($templateId, 'layouts/moderation') => 'moderation',
            str_starts_with($templateId, 'components/') => 'component',
            str_starts_with($templateId, 'plugins/') => 'plugin',
            default => 'forum',
        };

        $slots = match (true) {
            str_starts_with($templateId, 'layouts/') => ['header', 'before-content', 'after-content', 'footer'],
            str_starts_with($templateId, 'threads/') => ['thread.header', 'thread.after_posts'],
            str_starts_with($templateId, 'partials/postbit') => ['postbit.badges', 'postbit.actions'],
            default => [],
        };

        $optionalProps = str_starts_with($templateId, 'components/')
            ? ['props', 'slots']
            : ['title', 'content', 'stats', 'threads', 'categories', 'posts', 'user'];

        return new TemplateContract(
            id: $templateId,
            scope: $scope,
            version: ThemeManifest::API_VERSION,
            requiredProps: [],
            optionalProps: $optionalProps,
            slots: $slots,
            sampleData: [
                'title' => '',
                'content' => '',
                'missingTemplate' => $templateId,
                'props' => ['title' => '', 'content' => '', 'items' => []],
                'slots' => [],
                'stats' => ['threads' => 0, 'posts' => 0, 'users' => 0, 'online' => 0],
                'threads' => [],
                'categories' => [],
                'posts' => [],
            ]
        );
    }
}
