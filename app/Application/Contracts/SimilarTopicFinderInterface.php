<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface SimilarTopicFinderInterface
{
    public function findSimilar(string $title, int $limit = 5): array;

    public function calculateSimilarity(string $source, string $target): float;
}
