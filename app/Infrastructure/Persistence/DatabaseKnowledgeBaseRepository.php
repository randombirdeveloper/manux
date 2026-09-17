<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\KnowledgeGuide;
use App\Domain\Entities\KnowledgeGuideRevision;
use App\Domain\Repositories\KnowledgeBaseRepositoryInterface;

final class DatabaseKnowledgeBaseRepository implements KnowledgeBaseRepositoryInterface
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

    public function listPublishedGuides(
        string $tenantId = 'default',
        ?int $categoryId = null,
        ?string $locale = null,
        int $limit = 20,
        int $offset = 0
    ): array {
        $criteria = ['tenant_id' => $tenantId, 'status' => \App\Domain\Enums\KnowledgeGuideStatus::PUBLISHED->value];
        if ($categoryId !== null && $categoryId > 0) {
            $criteria['category_id'] = $categoryId;
        }
        if ($locale !== null && $locale !== '') {
            $criteria['content_locale'] = $locale;
        }

        $guides = $this->entityStore->findBy(KnowledgeGuide::class, $criteria, ['id' => 'DESC'], $limit, $offset);
        $results = [];

        foreach ($guides as $guide) {
            if (!$guide instanceof KnowledgeGuide || !$guide->current_published_revision_id) {
                continue;
            }

            $rev = $this->entityStore->find(KnowledgeGuideRevision::class, (int)$guide->current_published_revision_id);
            if (!$rev instanceof KnowledgeGuideRevision) {
                continue;
            }

            $results[] = [
                'id' => (int)$guide->id,
                'tenant_id' => (string)$guide->tenant_id,
                'category_id' => (int)$guide->category_id,
                'author_id' => (int)$guide->author_id,
                'content_locale' => (string)$guide->content_locale,
                'title' => (string)$rev->title,
                'slug' => (string)$rev->slug,
                'summary' => (string)$rev->summary,
                'published_at' => (string)$rev->published_at,
                'created_at' => (string)$guide->created_at,
            ];
        }

        return $results;
    }

    public function findPublishedGuide(int $id, string $tenantId = 'default'): ?array
    {
        $guide = $this->entityStore->findOneBy(KnowledgeGuide::class, [
            'id' => $id,
            'tenant_id' => $tenantId,
            'status' => \App\Domain\Enums\KnowledgeGuideStatus::PUBLISHED->value,
        ]);

        if (!$guide instanceof KnowledgeGuide || !$guide->current_published_revision_id) {
            return null;
        }

        $rev = $this->entityStore->find(KnowledgeGuideRevision::class, (int)$guide->current_published_revision_id);
        if (!$rev instanceof KnowledgeGuideRevision) {
            return null;
        }

        return [
            'id' => (int)$guide->id,
            'tenant_id' => (string)$guide->tenant_id,
            'category_id' => (int)$guide->category_id,
            'author_id' => (int)$guide->author_id,
            'source_thread_id' => $guide->source_thread_id,
            'source_post_id' => $guide->source_post_id,
            'content_locale' => (string)$guide->content_locale,
            'revision_id' => (int)$rev->id,
            'revision_number' => (int)$rev->revision_number,
            'title' => (string)$rev->title,
            'slug' => (string)$rev->slug,
            'summary' => (string)$rev->summary,
            'body' => (string)$rev->body,
            'published_at' => (string)$rev->published_at,
            'created_at' => (string)$guide->created_at,
            'updated_at' => (string)$guide->updated_at,
        ];
    }

    public function findPublishedGuideBySlug(string $slug, string $tenantId = 'default'): ?array
    {
        $rev = $this->entityStore->findOneBy(KnowledgeGuideRevision::class, [
            'slug' => $slug,
            'tenant_id' => $tenantId,
            'status' => \App\Domain\Enums\KnowledgeGuideRevisionStatus::PUBLISHED->value,
        ]);

        if (!$rev instanceof KnowledgeGuideRevision) {
            return null;
        }

        $guide = $this->entityStore->findOneBy(KnowledgeGuide::class, [
            'id' => (int)$rev->guide_id,
            'tenant_id' => $tenantId,
            'status' => \App\Domain\Enums\KnowledgeGuideStatus::PUBLISHED->value,
        ]);

        if (!$guide instanceof KnowledgeGuide) {
            return null;
        }

        return [
            'id' => (int)$guide->id,
            'tenant_id' => (string)$guide->tenant_id,
            'category_id' => (int)$guide->category_id,
            'author_id' => (int)$guide->author_id,
            'source_thread_id' => $guide->source_thread_id,
            'source_post_id' => $guide->source_post_id,
            'content_locale' => (string)$guide->content_locale,
            'revision_id' => (int)$rev->id,
            'revision_number' => (int)$rev->revision_number,
            'title' => (string)$rev->title,
            'slug' => (string)$rev->slug,
            'summary' => (string)$rev->summary,
            'body' => (string)$rev->body,
            'published_at' => (string)$rev->published_at,
            'created_at' => (string)$guide->created_at,
            'updated_at' => (string)$guide->updated_at,
        ];
    }

    public function listReviewQueue(string $tenantId = 'default', int $limit = 50): array
    {
        $guides = $this->entityStore->findBy(KnowledgeGuide::class, [
            'status' => \App\Domain\Enums\KnowledgeGuideStatus::REVIEW->value,
            'tenant_id' => $tenantId,
        ], ['id' => 'ASC'], $limit);

        $results = [];
        foreach ($guides as $guide) {
            if (!$guide instanceof KnowledgeGuide) {
                continue;
            }

            $rev = $this->entityStore->findOneBy(KnowledgeGuideRevision::class, [
                'guide_id' => (int)$guide->id,
                'status' => \App\Domain\Enums\KnowledgeGuideRevisionStatus::REVIEW->value,
            ]);

            if (!$rev instanceof KnowledgeGuideRevision) {
                continue;
            }

            $results[] = [
                'id' => (int)$guide->id,
                'tenant_id' => (string)$guide->tenant_id,
                'category_id' => (int)$guide->category_id,
                'author_id' => (int)$guide->author_id,
                'source_thread_id' => $guide->source_thread_id,
                'source_post_id' => $guide->source_post_id,
                'content_locale' => (string)$guide->content_locale,
                'created_at' => (string)$guide->created_at,
                'revision_id' => (int)$rev->id,
                'title' => (string)$rev->title,
                'slug' => (string)$rev->slug,
                'summary' => (string)$rev->summary,
                'body' => (string)$rev->body,
            ];
        }

        return $results;
    }

    public function findGuide(int $id, string $tenantId = 'default'): ?KnowledgeGuide
    {
        $guide = $this->entityStore->findOneBy(KnowledgeGuide::class, [
            'id' => $id,
            'tenant_id' => $tenantId,
        ]);

        return $guide instanceof KnowledgeGuide ? $guide : null;
    }

    public function findRevision(int $id, string $tenantId = 'default'): ?KnowledgeGuideRevision
    {
        $rev = $this->entityStore->findOneBy(KnowledgeGuideRevision::class, [
            'id' => $id,
            'tenant_id' => $tenantId,
        ]);

        return $rev instanceof KnowledgeGuideRevision ? $rev : null;
    }

    public function createGuideProposal(KnowledgeGuide $guide, KnowledgeGuideRevision $revision): int
    {
        $now = date('Y-m-d H:i:s');
        $guide->created_at = $now;
        $guide->updated_at = $now;
        $guide->setStatus(\App\Domain\Enums\KnowledgeGuideStatus::REVIEW);

        $this->entityStore->save($guide);

        $revision->guide_id = (int)$guide->id;
        $revision->tenant_id = (string)$guide->tenant_id;
        $revision->author_id = (int)$guide->author_id;
        $revision->revision_number = 1;
        $revision->setStatus(\App\Domain\Enums\KnowledgeGuideRevisionStatus::REVIEW);
        $revision->created_at = $now;

        $this->entityStore->save($revision);

        return (int)$guide->id;
    }

    public function reviewGuide(int $guideId, int $reviewerId, string $action, ?string $notes, string $tenantId = 'default'): bool
    {
        $guide = $this->findGuide($guideId, $tenantId);
        if (!$guide instanceof KnowledgeGuide) {
            return false;
        }

        $revs = $this->entityStore->findBy(KnowledgeGuideRevision::class, [
            'guide_id' => $guideId,
            'tenant_id' => $tenantId,
        ], ['revision_number' => 'DESC'], 1);
        $rev = $revs[0] ?? null;

        if (!$rev instanceof KnowledgeGuideRevision) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        if ($action === 'publish') {
            $rev->setStatus(\App\Domain\Enums\KnowledgeGuideRevisionStatus::PUBLISHED);
            $rev->reviewed_by = $reviewerId;
            $rev->review_notes = $notes;
            $rev->published_at = $now;
            $this->entityStore->save($rev);

            $guide->setStatus(\App\Domain\Enums\KnowledgeGuideStatus::PUBLISHED);
            $guide->current_published_revision_id = (int)$rev->id;
            $guide->updated_at = $now;
            $this->entityStore->save($guide);
        } else {
            $rev->setStatus(\App\Domain\Enums\KnowledgeGuideRevisionStatus::REJECTED);
            $rev->reviewed_by = $reviewerId;
            $rev->review_notes = $notes;
            $this->entityStore->save($rev);

            $guide->setStatus(\App\Domain\Enums\KnowledgeGuideStatus::REJECTED);
            $guide->updated_at = $now;
            $this->entityStore->save($guide);
        }

        return true;
    }
}
