<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Components;

use App\Core\Container;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPlugin;
use App\View\Components\AbstractComponent;
use App\View\TemplateEngine;

final class MediaListDiscoveryComponent extends AbstractComponent
{
    public function __construct(
        private ?MediaListDiscoveryRepositoryInterface $discoveryRepo = null,
        private ?TemplateEngine $view = null
    ) {
    }

    public function getName(): string
    {
        return 'media-list-discovery';
    }

    public function getCategory(): string
    {
        return 'media';
    }

    public function getIcon(): string
    {
        return 'fa-list-check';
    }

    public function getDefaultProps(): array
    {
        return [
            'initial_kind' => 'all',
            'initial_sort' => 'updated_desc',
            'limit' => 24,
            'show_header' => true,
            'show_stats' => true,
            'show_search' => true,
            'show_filters' => true,
            'show_create_cta' => true,
            'layout_mode' => 'grid',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'initial_kind' => 'select:all,collection,tier',
            'initial_sort' => 'select:updated_desc,created_desc,likes_desc,items_desc',
            'limit' => 'number',
            'show_header' => 'boolean',
            'show_stats' => 'boolean',
            'show_search' => 'boolean',
            'show_filters' => 'boolean',
            'show_create_cta' => 'boolean',
            'layout_mode' => 'select:grid,compact',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        if (!MediaLibraryPlugin::isAttached()) {
            return '';
        }

        $repo = $this->resolveRepo();
        $view = $this->resolveView();

        if ($repo === null || $view === null) {
            return '';
        }

        $mergedProps = $this->mergeProps($props);

        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;
        $tenantId = (string)($slots['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 'default'));

        $filters = new MediaListDiscoveryFilters(
            query: null,
            kind: (string)($mergedProps['initial_kind'] ?? 'all'),
            mediaProfile: 'all',
            visibility: 'all',
            sort: (string)($mergedProps['initial_sort'] ?? 'updated_desc'),
            page: 1,
            perPage: max(6, min(48, (int)($mergedProps['limit'] ?? 24)))
        );

        $paginated = $repo->paginate($filters, $viewerId, $viewerRoleId, $tenantId);

        $data = [
            'paginated' => $paginated,
            'filters' => $filters,
            'isLoggedIn' => $viewerId > 0,
            'currentUser' => $viewer,
            'props' => $mergedProps,
        ];

        return $view->render('plugin.media::lists/partials/widget', $data, null);
    }

    private function resolveRepo(): ?MediaListDiscoveryRepositoryInterface
    {
        if ($this->discoveryRepo !== null) {
            return $this->discoveryRepo;
        }

        if (class_exists(Container::class) && Container::getInstance()->has(MediaListDiscoveryRepositoryInterface::class)) {
            return Container::getInstance()->get(MediaListDiscoveryRepositoryInterface::class);
        }

        return null;
    }

    private function resolveView(): ?TemplateEngine
    {
        if ($this->view !== null) {
            return $this->view;
        }

        if (class_exists(Container::class) && Container::getInstance()->has(TemplateEngine::class)) {
            return Container::getInstance()->get(TemplateEngine::class);
        }

        return null;
    }
}
