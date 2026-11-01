<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Modules\Experience\Domain\Repository\ForumLayoutSettingsRepositoryInterface;
use App\Domain\ValueObjects\ForumLayoutContext;
use App\Domain\ValueObjects\ForumLayoutMode;

class ForumLayoutSettingsService
{
    private ForumLayoutSettingsRepositoryInterface $repository;
    private array $runtimeCache = [];

    public function __construct(ForumLayoutSettingsRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getMode(string $themeName, string $tenantId = 'default'): ForumLayoutMode
    {
        $context = $this->getContext($themeName, $tenantId);
        return $context->layout;
    }

    public function getContext(string $themeName, string $tenantId = 'default'): ForumLayoutContext
    {
        $cacheKey = $tenantId . ':' . $themeName;
        if (isset($this->runtimeCache[$cacheKey])) {
            return $this->runtimeCache[$cacheKey];
        }

        $data = $this->repository->getLayout($themeName, $tenantId);
        if ($data === null && $themeName !== 'default') {
            $data = $this->repository->getLayout('default', $tenantId);
        }
        if ($data === null) {
            $context = new ForumLayoutContext(
                tenantId: $tenantId,
                themeName: $themeName,
                layout: ForumLayoutMode::Classic,
                version: 1
            );
            $this->runtimeCache[$cacheKey] = $context;
            return $context;
        }

        $mode = ForumLayoutMode::fromOrDefault($data['mode'] ?? null, ForumLayoutMode::Classic);
        $version = (int)($data['version'] ?? 1);

        $context = new ForumLayoutContext(
            tenantId: $tenantId,
            themeName: $themeName,
            layout: $mode,
            version: $version
        );

        $this->runtimeCache[$cacheKey] = $context;
        return $context;
    }

    public function saveMode(string $themeName, string $tenantId, ForumLayoutMode $mode, int $expectedVersion): int
    {
        $newVersion = $this->repository->saveLayout($themeName, $tenantId, $mode, $expectedVersion);

        $cacheKey = $tenantId . ':' . $themeName;
        $this->runtimeCache[$cacheKey] = new ForumLayoutContext(
            tenantId: $tenantId,
            themeName: $themeName,
            layout: $mode,
            version: $newVersion
        );

        return $newVersion;
    }

    public function resetCache(): void
    {
        $this->runtimeCache = [];
    }
}
