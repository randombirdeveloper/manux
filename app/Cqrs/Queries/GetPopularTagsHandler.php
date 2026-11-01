<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;

class GetPopularTagsHandler implements QueryHandlerInterface
{
    private TagRepositoryInterface $tags;

    public function __construct(?TagRepositoryInterface $tags = null)
    {
        $this->tags = $tags ?? app(TagRepositoryInterface::class);
    }

    public function handle(object $query): array
    {
        if (!$query instanceof GetPopularTagsQuery) {
            throw new \InvalidArgumentException('Expected instance of ' . GetPopularTagsQuery::class);
        }

        return $this->tags->findPopular($query->limit);
    }
}
