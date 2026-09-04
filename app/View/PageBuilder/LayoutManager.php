<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

use App\Application\Contracts\PageLayoutRepositoryInterface as ApplicationPageLayoutRepositoryInterface;
use App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface;

class LayoutManager implements PageLayoutRepositoryInterface, ApplicationPageLayoutRepositoryInterface
{
    private PageLayoutRepositoryInterface $repository;

    public function __construct(?PageLayoutRepositoryInterface $repository = null)
    {
        if ($repository !== null) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(PageLayoutRepositoryInterface::class)) {
            $this->repository = app(PageLayoutRepositoryInterface::class);
        } elseif (function_exists('app') && app()->has(ApplicationPageLayoutRepositoryInterface::class)) {
            $this->repository = app(ApplicationPageLayoutRepositoryInterface::class);
        } else {
            $this->repository = new class implements PageLayoutRepositoryInterface {
                public function saveLayout(string $name, string $slug, array $layoutData, string $routePattern = '', string $tenantId = 'default', int $authorId = 0): int { return 0; }
                public function getLayoutBySlug(string $slug, string $tenantId = 'default'): ?array { return null; }
                public function getAllLayouts(string $tenantId = 'default'): array { return []; }
                public function deleteLayout(string $slug, string $tenantId = 'default'): bool { return false; }
                public function getRevisions(int $layoutId): array { return []; }
                public function getDefaultHomeLayout(): array { return ['blocks' => []]; }
            };
        }
    }

    public function saveLayout(string $name, string $slug, array $layoutData, string $routePattern = '', string $tenantId = 'default', int $authorId = 0): int
    {
        return $this->repository->saveLayout($name, $slug, $layoutData, $routePattern, $tenantId, $authorId);
    }

    public function getLayoutBySlug(string $slug, string $tenantId = 'default'): ?array
    {
        return $this->repository->getLayoutBySlug($slug, $tenantId);
    }

    public function getAllLayouts(string $tenantId = 'default'): array
    {
        return $this->repository->getAllLayouts($tenantId);
    }

    public function deleteLayout(string $slug, string $tenantId = 'default'): bool
    {
        return $this->repository->deleteLayout($slug, $tenantId);
    }

    public function getRevisions(int $layoutId): array
    {
        return $this->repository->getRevisions($layoutId);
    }

    public function getDefaultHomeLayout(): array
    {
        return $this->repository->getDefaultHomeLayout();
    }
}
