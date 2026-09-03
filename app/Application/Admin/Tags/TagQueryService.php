<?php

declare(strict_types=1);

namespace App\Application\Admin\Tags;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Tag;

final class TagQueryService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getAllTags(): array
    {
        return $this->entities->findBy(Tag::class, [], ['name' => 'ASC']);
    }

    public function getTag(int $id): ?Tag
    {
        $tag = $this->entities->find(Tag::class, $id);
        return $tag instanceof Tag ? $tag : null;
    }
}
