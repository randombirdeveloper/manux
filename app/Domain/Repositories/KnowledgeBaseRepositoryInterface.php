<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\KnowledgeGuide;
use App\Domain\Entities\KnowledgeGuideRevision;

interface KnowledgeBaseRepositoryInterface
{
    public function listPublishedGuides(string $tenantId = 'default', ?int $categoryId = null, ?string $locale = null, int $limit = 20, int $offset = 0): array;

    public function findPublishedGuide(int $id, string $tenantId = 'default'): ?array;

    public function findPublishedGuideBySlug(string $slug, string $tenantId = 'default'): ?array;

    public function listReviewQueue(string $tenantId = 'default', int $limit = 50): array;

    public function findGuide(int $id, string $tenantId = 'default'): ?KnowledgeGuide;

    public function findRevision(int $id, string $tenantId = 'default'): ?KnowledgeGuideRevision;

    public function createGuideProposal(KnowledgeGuide $guide, KnowledgeGuideRevision $revision): int;

    public function reviewGuide(int $guideId, int $reviewerId, string $action, ?string $notes, string $tenantId = 'default'): bool;
}
