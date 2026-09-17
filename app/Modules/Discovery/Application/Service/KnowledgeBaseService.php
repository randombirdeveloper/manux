<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\Connection;
use App\Domain\Entities\KnowledgeGuide;
use App\Domain\Entities\KnowledgeGuideRevision;
use App\Domain\Repositories\CommunityFeatureRepositoryInterface;
use App\Domain\Repositories\KnowledgeBaseRepositoryInterface;
use App\Infrastructure\Persistence\DatabaseCommunityFeatureRepository;
use App\Infrastructure\Persistence\DatabaseKnowledgeBaseRepository;

final class KnowledgeBaseService
{
    private KnowledgeBaseRepositoryInterface $repo;
    private CommunityFeatureRepositoryInterface $featureRepo;

    public function __construct(
        ?KnowledgeBaseRepositoryInterface $repo = null,
        ?CommunityFeatureRepositoryInterface $featureRepo = null,
        ?Connection $connection = null
    ) {
        $conn = $connection ?? new Connection();
        $this->repo = $repo ?? new DatabaseKnowledgeBaseRepository($conn);
        $this->featureRepo = $featureRepo ?? new DatabaseCommunityFeatureRepository($conn);
    }

    public function isFeatureEnabled(string $tenantId = 'default'): bool
    {
        return $this->featureRepo->isEnabled('knowledge_base', $tenantId);
    }

    public function listGuides(
        string $tenantId = 'default',
        ?int $categoryId = null,
        ?string $locale = null,
        int $limit = 20,
        int $offset = 0
    ): array {
        if (!$this->isFeatureEnabled($tenantId)) {
            return [];
        }

        return $this->repo->listPublishedGuides($tenantId, $categoryId, $locale, $limit, $offset);
    }

    public function getGuide(int $id, string $tenantId = 'default'): ?array
    {
        if (!$this->isFeatureEnabled($tenantId)) {
            return null;
        }

        $guide = $this->repo->findPublishedGuide($id, $tenantId);
        if (!$guide) {
            return null;
        }

        $guide['schema_org'] = $this->generateSchemaOrg($guide);
        return $guide;
    }

    public function getGuideBySlug(string $slug, string $tenantId = 'default'): ?array
    {
        if (!$this->isFeatureEnabled($tenantId)) {
            return null;
        }

        $guide = $this->repo->findPublishedGuideBySlug($slug, $tenantId);
        if (!$guide) {
            return null;
        }

        $guide['schema_org'] = $this->generateSchemaOrg($guide);
        return $guide;
    }

    public function proposeGuide(
        string $tenantId,
        int $authorId,
        int $categoryId,
        string $title,
        string $body,
        ?string $summary = null,
        ?int $sourceThreadId = null,
        ?int $sourcePostId = null,
        string $locale = 'tr'
    ): int {
        $guide = new KnowledgeGuide();
        $guide->tenant_id = $tenantId;
        $guide->author_id = $authorId;
        $guide->category_id = $categoryId;
        $guide->source_thread_id = $sourceThreadId;
        $guide->source_post_id = $sourcePostId;
        $guide->content_locale = $locale;

        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9_-]+/', '-', $title), '-'));
        if ($slug === '') {
            $slug = 'guide-' . bin2hex(random_bytes(4));
        }

        $revision = new KnowledgeGuideRevision();
        $revision->tenant_id = $tenantId;
        $revision->author_id = $authorId;
        $revision->title = $title;
        $revision->slug = $slug;
        $revision->summary = $summary ?? mb_substr(strip_tags($body), 0, 160);
        $revision->body = $body;

        return $this->repo->createGuideProposal($guide, $revision);
    }

    public function reviewGuide(int $guideId, int $reviewerId, string $action, ?string $notes, string $tenantId = 'default'): bool
    {
        return $this->repo->reviewGuide($guideId, $reviewerId, $action, $notes, $tenantId);
    }

    public function listReviewQueue(string $tenantId = 'default', int $limit = 50): array
    {
        if (!$this->isFeatureEnabled($tenantId)) {
            return [];
        }

        return $this->repo->listReviewQueue($tenantId, $limit);
    }

    public function generateSchemaOrg(array $guide): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'TechArticle',
            'headline' => (string)($guide['title'] ?? ''),
            'description' => (string)($guide['summary'] ?? ''),
            'inLanguage' => (string)($guide['content_locale'] ?? 'tr'),
            'datePublished' => (string)($guide['published_at'] ?? ''),
            'dateModified' => (string)($guide['updated_at'] ?? ($guide['created_at'] ?? '')),
            'author' => [
                '@type' => 'Person',
                'identifier' => (int)($guide['author_id'] ?? 0),
            ],
            'articleBody' => (string)($guide['body'] ?? ''),
        ];
    }
}
