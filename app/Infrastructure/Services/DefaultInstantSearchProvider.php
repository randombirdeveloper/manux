<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\InstantSearchProviderInterface;
use App\Database\EntityManager;
use App\Search\SearchManager;
use App\Search\SearchNormalizer;

final class DefaultInstantSearchProvider implements InstantSearchProviderInterface
{
    private SearchManager $searchManager;
    private EntityManager $em;

    public function __construct(?SearchManager $searchManager = null, ?EntityManager $em = null)
    {
        $this->searchManager = $searchManager ?? app(SearchManager::class);
        $this->em = $em ?? app(EntityManager::class);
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
        $pdo = $this->em->getConnection()->getPdo();

        $stmt = $pdo->prepare("SELECT id, title, slug, created_at FROM threads WHERE title LIKE :q1 OR title LIKE :q2 LIMIT 10");
        if ($stmt === false) {
            return [
                'results' => [],
                'engine' => 'sql_fallback',
            ];
        }
        $stmt->execute([
            'q1' => '%' . $q . '%',
            'q2' => '%' . $normalized . '%',
        ]);

        $threads = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'results' => $threads,
            'engine' => 'sql_fallback',
        ];
    }
}
