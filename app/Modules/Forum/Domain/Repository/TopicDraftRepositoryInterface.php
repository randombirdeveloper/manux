<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

use App\Plugins\TopicDraftPlugin\Entities\TopicDraft;

interface TopicDraftRepositoryInterface
{
    public function findDraft(int $userId, string $type, ?int $categoryId = null): ?TopicDraft;

    public function saveDraft(
        int $userId,
        string $type,
        ?int $categoryId,
        ?string $title,
        string $content,
        string|int $tenantId = 1,
        ?int $revision = null,
        ?int $expectedRevision = null
    ): TopicDraft;

    public function deleteDraft(int $userId, string $type, ?int $categoryId = null): void;
}
