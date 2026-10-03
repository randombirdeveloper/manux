<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Exceptions\DraftConflictException;
use App\Modules\Forum\Domain\Repository\TopicDraftRepositoryInterface;
use App\Plugins\TopicDraftPlugin\Entities\TopicDraft;

class DatabaseTopicDraftRepository implements TopicDraftRepositoryInterface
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

    public function findDraft(int $userId, string $type, ?int $categoryId = null): ?TopicDraft
    {
        $criteria = ['user_id' => $userId, 'draft_type' => $type];
        if ($categoryId !== null) {
            $criteria['category_id'] = $categoryId;
        }

        $draft = $this->entityStore->findOneBy(TopicDraft::class, $criteria);
        return $draft instanceof TopicDraft ? $draft : null;
    }

    public function saveDraft(
        int $userId,
        string $type,
        ?int $categoryId,
        ?string $title,
        string $content,
        string|int $tenantId = 1,
        ?int $revision = null,
        ?int $expectedRevision = null
    ): TopicDraft {
        $criteria = ['user_id' => $userId, 'draft_type' => $type];
        if ($categoryId !== null) {
            $criteria['category_id'] = $categoryId;
        }

        $draft = $this->entityStore->findOneBy(TopicDraft::class, $criteria);
        if (!$draft instanceof TopicDraft) {
            if ($expectedRevision !== null && $expectedRevision > 0) {
                throw new DraftConflictException('Expected existing draft with revision ' . $expectedRevision . ', none found.');
            }
            $draft = new TopicDraft();
            $draft->user_id = $userId;
            $draft->draft_type = $type;
            $draft->category_id = $categoryId;
            $draft->tenant_id = (string)$tenantId;
            $draft->revision = $revision ?? 1;
        } else {
            if ($expectedRevision !== null && (int)$draft->revision !== $expectedRevision) {
                throw new DraftConflictException('Draft revision conflict: expected ' . $expectedRevision . ', current ' . (int)$draft->revision);
            }

            $draft->tenant_id = (string)$tenantId;
            if ($revision !== null) {
                $draft->revision = $revision;
            } else {
                $draft->revision = (int)$draft->revision + 1;
            }
        }

        $draft->title = $title;
        $draft->content = $content;
        $draft->content_format = 'markdown_v1';
        $draft->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($draft);
        return $draft;
    }

    public function deleteDraft(int $userId, string $type, ?int $categoryId = null): void
    {
        $criteria = ['user_id' => $userId, 'draft_type' => $type];
        if ($categoryId !== null) {
            $criteria['category_id'] = $categoryId;
        }

        $this->entityStore->deleteWhere(TopicDraft::class, $criteria);
    }
}
