<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\InstantSearchProviderInterface;
use App\Domain\Entities\Thread;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Search\SearchManager;
use App\Search\SearchNormalizer;

final class DefaultInstantSearchProvider implements InstantSearchProviderInterface
{
    private SearchManager $searchManager;
    private ThreadRepositoryInterface $threads;

    public function __construct(?SearchManager $searchManager = null, ?ThreadRepositoryInterface $threads = null)
    {
        $this->searchManager = $searchManager ?? app(SearchManager::class);
        if ($threads !== null) {
            $this->threads = $threads;
        } elseif (function_exists('app') && app()->has(ThreadRepositoryInterface::class)) {
            $this->threads = app(ThreadRepositoryInterface::class);
        } else {
            $this->threads = new EntityManagerThreadRepository();
        }
    }

    public function search(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return ['results' => [], 'engine' => 'none'];
        }

        $driver = $this->searchManager->getDriver();
        if ($driver !== null && $driver->isEnabled()) {
            $hits = $driver->search('threads', $q, 10);
            if (!empty($hits)) {
                return ['results' => $hits, 'engine' => 'meilisearch'];
            }
        }

        $normalized = SearchNormalizer::normalize($q);
        $entities = $this->threads->findBy([
            '$or' => [
                ['title' => ['operator' => 'LIKE', 'value' => '%' . $q . '%']],
                ['title' => ['operator' => 'LIKE', 'value' => '%' . $normalized . '%']],
            ],
        ], [], 10);

        $threads = array_map(static fn($t): array => [
            'id' => $t->id,
            'title' => $t->title,
            'slug' => $t->slug,
            'created_at' => $t->created_at,
        ], $entities);

        return [
            'results' => $threads,
            'engine' => 'sql_fallback',
        ];
    }
}
