<?php

declare(strict_types=1);

namespace App\View\ViewModels;

use App\Services\ForumStatsPolicy;
use App\Services\ThemeResolutionService;
use App\View\Shell\ForumShell;

final readonly class ShellViewModel
{
    public bool $isSidebarLayout;
    public string $initialSidebarState;
    public int $layoutVersion;
    public bool $isPreviewMode;
    public ?array $livePreviewData;
    public array $pageNavigation;
    public bool $shouldShowStats;
    public string $currentRoute;
    public array $shellNodes;

    public function __construct(
        ?string $currentRoute = null,
        ?array $navigation = null,
        ?ThemeResolutionService $themeResolver = null,
        ?ForumShell $forumShell = null,
        bool $hasStatsRendered = false,
        bool $hideGlobalStats = false
    ) {
        $resolver = $themeResolver ?? new ThemeResolutionService();
        $shell = $forumShell ?? new ForumShell();
        $layoutContext = $resolver->resolveLayoutContext();

        $this->isSidebarLayout = $layoutContext->isSidebar();
        $this->layoutVersion = (int)$layoutContext->version;
        $this->isPreviewMode = $resolver->isPreviewMode();
        $this->livePreviewData = $shell->getPreviewTokenData();
        $tenantId = (string)($_SESSION['tenant_id'] ?? 'default');
        $theme = function_exists('theme_name') ? (string)theme_name() : 'default';
        $userId = (int)($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0));
        $this->shellNodes = $shell->resolveShellDocument($tenantId, $theme, $userId > 0 ? $userId : null, $this->livePreviewData !== null)->nodes;

        $rawSidebarCookie = (string)($_COOKIE['sidebar_state'] ?? 'full');
        $this->initialSidebarState = in_array($rawSidebarCookie, ['full', 'icons', 'closed'], true) ? $rawSidebarCookie : 'full';

        $navDefaults = [
            'home' => false,
            'search' => false,
            'create' => false,
            'notifications' => false,
            'profile' => false,
            'thread' => false,
        ];
        $this->pageNavigation = array_merge($navDefaults, $navigation ?? []);

        $this->currentRoute = $currentRoute ?? '';
        $this->shouldShowStats = ForumStatsPolicy::shouldDisplay($this->currentRoute)
            && !$hasStatsRendered
            && !$hideGlobalStats;
    }

    public function getNavigationJson(): string
    {
        return htmlspecialchars(
            (string)json_encode($this->pageNavigation, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    public function isShellNodeVisible(string ...$identifiers): bool
    {
        $node = $this->findShellNode($this->shellNodes, $identifiers);
        return $node === null || (($node['props']['visible'] ?? true) !== false && ($node['props']['is_hidden'] ?? false) !== true);
    }

    public function getShellNodeProps(string ...$identifiers): array
    {
        $node = $this->findShellNode($this->shellNodes, $identifiers);
        return is_array($node['props'] ?? null) ? $node['props'] : [];
    }

    private function findShellNode(array $nodes, array $identifiers): ?array
    {
        foreach ($nodes as $node) {
            $values = [(string)($node['id'] ?? ''), (string)($node['name'] ?? ''), (string)($node['role'] ?? '')];
            if (array_intersect($identifiers, $values) !== []) {
                return $node;
            }
            $found = $this->findShellNode((array)($node['children'] ?? []), $identifiers);
            if ($found !== null) {
                return $found;
            }
        }
        return null;
    }
}
