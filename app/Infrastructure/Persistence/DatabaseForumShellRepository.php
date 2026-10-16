<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Repositories\ForumShellRepositoryInterface;

final class DatabaseForumShellRepository implements ForumShellRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function getActiveReleaseVersion(string $tenantId = 'default', string $theme = 'default'): int
    {
        try {
            $state = $this->entityStore->tableFindOne('forum_design_state', [
                'tenant_id' => $tenantId,
                'theme' => $theme,
            ]);
            return isset($state['active_release_version']) ? (int)$state['active_release_version'] : 1;
        } catch (\Throwable) {
            return 1;
        }
    }

    public function findDraftDocumentsJson(string $tenantId, string $theme, int $userId): ?string
    {
        try {
            $draft = $this->entityStore->tableFindOne('forum_design_drafts', [
                'tenant_id' => $tenantId,
                'theme' => $theme,
                'user_id' => $userId,
            ]);
            return isset($draft['documents_json']) && is_string($draft['documents_json']) ? $draft['documents_json'] : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function findActiveReleaseShellRevisionDataJson(string $tenantId, string $theme): ?string
    {
        try {
            $state = $this->entityStore->tableFindOne('forum_design_state', [
                'tenant_id' => $tenantId,
                'theme' => $theme,
            ]);
            if ($state && !empty($state['active_release_id'])) {
                $release = $this->entityStore->tableFindOne('forum_design_releases', [
                    'id' => (int)$state['active_release_id'],
                ]);
                if ($release && !empty($release['manifest_json'])) {
                    $manifest = json_decode((string)$release['manifest_json'], true);
                    if (is_array($manifest)) {
                        $revId = (int)($manifest['shell_revision_id']
                            ?? ($manifest['shell:global']['revision_id']
                            ?? ($manifest['shell:classic']['revision_id']
                            ?? ($manifest['shell:sidebar']['revision_id'] ?? 0))));
                        if ($revId > 0) {
                            $revision = $this->entityStore->tableFindOne('layout_revisions', [
                                'id' => $revId,
                            ]);
                            if ($revision && !empty($revision['data_json']) && is_string($revision['data_json'])) {
                                return $revision['data_json'];
                            }
                        }
                    }
                }
            }
        } catch (\Throwable) {
            return null;
        }
        return null;
    }

    public function findPageLayoutData(string $tenantId, string $theme, string $scope = 'shell'): ?string
    {
        try {
            $layout = $this->entityStore->tableFindOne('page_layouts', [
                'tenant_id' => $tenantId,
                'theme' => $theme,
                'scope' => $scope,
            ]);
            return isset($layout['layout_data']) && is_string($layout['layout_data']) ? $layout['layout_data'] : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
