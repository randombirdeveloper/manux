<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Infrastructure\Services\DefaultSimilarTopicFinder;
use Psr\Http\Message\ResponseInterface as Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class SimilarTopicApiController extends ApiController
{
    private SimilarTopicFinderInterface $finder;

    public function __construct(?SimilarTopicFinderInterface $finder = null)
    {
        $this->finder = $finder ?? (function_exists('app') && app()->has(SimilarTopicFinderInterface::class) ? app(SimilarTopicFinderInterface::class) : new DefaultSimilarTopicFinder());
    }

    public function search(ServerRequestInterface $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $title = (string)($params['title'] ?? $params['q'] ?? '');
        $limit = max(1, min(15, (int)($params['limit'] ?? 5)));

        $results = $this->finder->findSimilar($title, $limit);

        return $this->jsonResponse([
            'query' => $title,
            'count' => count($results),
            'similar_topics' => $results,
        ]);
    }
}
