<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum KnowledgeGuideRevisionStatus: int
{
    use IntStatusEnumTrait;

    case DRAFT = 0;
    case REVIEW = 1;
    case PUBLISHED = 2;
    case REJECTED = 3;
    case ARCHIVED = 4;

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'knowledge_guide_revision.status.draft',
            self::REVIEW => 'knowledge_guide_revision.status.review',
            self::PUBLISHED => 'knowledge_guide_revision.status.published',
            self::REJECTED => 'knowledge_guide_revision.status.rejected',
            self::ARCHIVED => 'knowledge_guide_revision.status.archived',
        };
    }
}
