<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum KnowledgeGuideStatus: int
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
            self::DRAFT => 'knowledge_guide.status.draft',
            self::REVIEW => 'knowledge_guide.status.review',
            self::PUBLISHED => 'knowledge_guide.status.published',
            self::REJECTED => 'knowledge_guide.status.rejected',
            self::ARCHIVED => 'knowledge_guide.status.archived',
        };
    }
}
