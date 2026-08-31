<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Domain\Repositories\TagRepositoryInterface;

class GetPopularTagsHandler implements QueryHandlerInterface
{
    private TagRepositoryInterface $tags;

    public function __construct(?TagRepositoryInterface $tags = null)
    {
        $this->tags = $tags ?? app(TagRepositoryInterface::class);
    }

    public function handle(object $query): array
    {
        assert($query instanceof GetPopularTagsQuery);

        return $this->tags->findPopular($query->limit);
    }
}
