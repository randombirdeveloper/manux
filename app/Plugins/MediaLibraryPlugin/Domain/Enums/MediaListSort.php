<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaListSort: string
{
    case UPDATED_DESC = 'updated_desc';
    case SCORE_DESC = 'score_desc';
    case TITLE_ASC = 'title_asc';
    case PROGRESS_DESC = 'progress_desc';

    public function label(): string
    {
        return match ($this) {
            self::UPDATED_DESC => __('media.sort.updated_desc'),
            self::SCORE_DESC => __('media.sort.score_desc'),
            self::TITLE_ASC => __('media.sort.title_asc'),
            self::PROGRESS_DESC => __('media.sort.progress_desc'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromOrDefault(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::UPDATED_DESC;
        }

        return self::tryFrom(strtolower(trim($value))) ?? self::UPDATED_DESC;
    }
}
