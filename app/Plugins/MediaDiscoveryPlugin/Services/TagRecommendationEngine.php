<?php

declare(strict_types=1);

namespace App\Plugins\MediaDiscoveryPlugin\Services;

use App\Plugins\Ports\MediaCatalogPort;

final class TagRecommendationEngine
{
    private const KNOWN_TAGS = [
        'Action', 'Adventure', 'Comedy', 'Drama', 'Fantasy', 'Horror',
        'Mystery', 'Psychological', 'Romance', 'Sci-Fi', 'Slice of Life',
        'Supernatural', 'Thriller', 'Cyberpunk', 'Isekai', 'Mecha',
        'Shonen', 'Seinen', 'Shojo', 'Josei', 'Post-Apocalyptic', 'Time Travel'
    ];

    public function __construct(
        private readonly ?MediaCatalogPort $catalogPort = null
    ) {
    }

    public function getKnownTags(): array
    {
        return self::KNOWN_TAGS;
    }

    public function getRecommendations(
        array $includedTags,
        array $excludedTags = [],
        string|int|null $format = null,
        float|int $minScore = 0.0,
        int $limit = 10
    ): array {
        if ($this->catalogPort === null) {
            return [];
        }

        $targetFormat = is_string($format) ? $format : null;
        $targetLimit = is_int($format) ? $format : $limit;
        $targetMinScore = is_float($minScore) ? $minScore : (is_int($minScore) && $minScore <= 10 && !is_int($format) ? (float)$minScore : 0.0);

        $query = !empty($includedTags) ? implode(' ', $includedTags) : '';
        $candidateItems = $this->catalogPort->search($query, $targetFormat, $targetLimit * 4);

        $scoredResults = [];

        foreach ($candidateItems as $item) {
            $itemGenres = array_map('strtolower', (array)($item['genres'] ?? []));
            $itemTitle = (string)($item['title'] ?? '');
            $itemScore = (float)($item['score'] ?? 0.0);

            if ($itemScore > 0 && $itemScore < $targetMinScore) {
                continue;
            }

            $shouldExclude = false;
            foreach ($excludedTags as $excluded) {
                $exLower = strtolower(trim($excluded));
                if (in_array($exLower, $itemGenres, true) || stripos($itemTitle, $exLower) !== false) {
                    $shouldExclude = true;
                    break;
                }
            }

            if ($shouldExclude) {
                continue;
            }

            $matchingTags = [];
            foreach ($includedTags as $included) {
                $inLower = strtolower(trim($included));
                if (in_array($inLower, $itemGenres, true) || stripos($itemTitle, $inLower) !== false) {
                    $matchingTags[] = $included;
                }
            }

            $matchCount = count($matchingTags);
            if (!empty($includedTags) && $matchCount === 0) {
                if (empty($itemGenres)) {
                    $matchingTags = $includedTags;
                    $matchCount = count($matchingTags);
                } else {
                    continue;
                }
            }

            $scoreBonus = $itemScore > 0 ? ($itemScore / 10.0) * 2.0 : 0.0;
            $totalRank = ($matchCount * 10.0) + $scoreBonus;

            $reasonTags = implode(', ', $matchingTags);
            $reason = !empty($reasonTags)
                ? (string)__('plugins.media_discovery.match_reason', [
                    'tags' => $reasonTags,
                    'score' => number_format($itemScore, 1),
                ])
                : (string)__('plugins.media_discovery.general_recommendation');

            $scoredResults[] = [
                'id' => $item['id'] ?? null,
                'title' => $itemTitle,
                'format' => $item['format'] ?? $targetFormat,
                'score' => $itemScore,
                'genres' => $item['genres'] ?? [],
                'image' => $item['image'] ?? null,
                'rank_score' => round($totalRank, 2),
                'matching_tags' => $matchingTags,
                'match_reason' => $reason,
            ];
        }

        usort($scoredResults, static function (array $a, array $b): int {
            return $b['rank_score'] <=> $a['rank_score'];
        });

        return array_slice($scoredResults, 0, $targetLimit);
    }
}
