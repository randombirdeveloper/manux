<?php

declare(strict_types=1);

namespace App\Seo;

use App\Application\Contracts\SimilarTopicFinderInterface;

final class RelatedTopicsSuggester
{
    private SimilarTopicFinderInterface $finder;

    public function __construct(SimilarTopicFinderInterface $finder)
    {
        $this->finder = $finder;
    }

    public function suggest(int $currentThreadId, string $title, int $limit = 5): array
    {
        if (trim($title) === '' || $limit <= 0) {
            return [];
        }

        $candidates = $this->finder->findSimilar($title, $limit + 2);
        $filtered = [];

        foreach ($candidates as $candidate) {
            $candidateId = is_array($candidate) ? (int)($candidate['id'] ?? 0) : (is_object($candidate) ? (int)($candidate->id ?? 0) : 0);
            if ($candidateId > 0 && $candidateId !== $currentThreadId) {
                $filtered[] = $candidate;
                if (count($filtered) >= $limit) {
                    break;
                }
            }
        }

        return $filtered;
    }
}
