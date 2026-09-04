<?php

declare(strict_types=1);

namespace App\Application\Admin\Tags;

use App\Domain\Entities\Tag;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;

final class TagQueryService
{
    public function __construct(
        private readonly TagRepositoryInterface $tags
    ) {
    }

    public function getAllTags(): array
    {
        return $this->tags->findBy([], ['name' => 'ASC']);
    }

    public function getTag(int $id): ?Tag
    {
        $tag = $this->tags->find($id);
        return $tag instanceof Tag ? $tag : null;
    }
}
