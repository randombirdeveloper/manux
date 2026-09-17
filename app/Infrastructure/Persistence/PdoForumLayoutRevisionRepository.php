<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\ForumLayoutRevision;
use App\Domain\Repositories\ForumLayoutRevisionRepositoryInterface;
use App\Domain\ValueObjects\ForumLayoutMode;

class PdoForumLayoutRevisionRepository implements ForumLayoutRevisionRepositoryInterface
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

    public function record(
        string $themeName,
        string $tenantId,
        ForumLayoutMode $mode,
        int $version,
        int $authorId = 0,
        ?string $note = null
    ): ForumLayoutRevision {
        $revision = new ForumLayoutRevision();
        $revision->theme_name = $themeName;
        $revision->tenant_id = $tenantId;
        $revision->mode = $mode->value;
        $revision->version = $version;
        $revision->author_id = $authorId;
        $revision->note = $note;
        $revision->created_at = date('Y-m-d H:i:s');

        $this->entityStore->save($revision);
        $this->entityStore->flush();

        return $revision;
    }

    public function getRevisions(string $themeName, string $tenantId = 'default', int $limit = 20): array
    {
        return $this->entityStore->findBy(
            ForumLayoutRevision::class,
            [
                'theme_name' => $themeName,
                'tenant_id' => $tenantId,
            ],
            ['id' => 'DESC'],
            $limit
        );
    }

    public function getRevision(int $id): ?ForumLayoutRevision
    {
        $revision = $this->entityStore->find(ForumLayoutRevision::class, $id);
        if ($revision instanceof ForumLayoutRevision) {
            return $revision;
        }

        return null;
    }
}
