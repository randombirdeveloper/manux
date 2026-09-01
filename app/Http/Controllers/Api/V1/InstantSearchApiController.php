<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Search\SearchManager;
use App\Search\SearchNormalizer;
use App\Database\EntityManager;

class InstantSearchApiController extends ApiController
{
    private SearchManager $searchManager;
    private EntityManager $em;

    public function __construct(?SearchManager $searchManager = null, ?EntityManager $em = null)
    {
        $this->searchManager = $searchManager ?? app(SearchManager::class);
        $this->em = $em ?? app(EntityManager::class);
    }

    public function search(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $q = trim((string)($queryParams['q'] ?? ''));

        if ($q === '') {
            return $this->jsonResponse(['results' => [], 'engine' => 'none']);
        }

        $driver = $this->searchManager->getDriver();
        if ($driver !== null && $driver->isEnabled()) {
            $hits = $driver->search('threads', $q, 10);
            if (!empty($hits)) {
                return $this->jsonResponse(['results' => $hits, 'engine' => 'meilisearch']);
            }
        }

        $normalized = SearchNormalizer::normalize($q);
        $pdo = $this->em->getConnection()->getPdo();

        $stmt = $pdo->prepare("SELECT id, title, slug, created_at FROM threads WHERE title LIKE :q1 OR title LIKE :q2 LIMIT 10");
        $stmt->execute([
            'q1' => '%' . $q . '%',
            'q2' => '%' . $normalized . '%',
        ]);

        $threads = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return $this->jsonResponse([
            'results' => is_array($threads) ? $threads : [],
            'engine' => 'sql_fallback',
        ]);
    }
}
