<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Enums;

enum BlogPostStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case ARCHIVED = 'archived';
    case TRASHED = 'trashed';

    public function isPublished(): bool
    {
        return $this === self::PUBLISHED;
    }

    public function isDraft(): bool
    {
        return $this === self::DRAFT;
    }
}
