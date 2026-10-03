<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

class FeedScoringEngine
{
    public function calculateScore(array $topic, array $context): float
    {
        $learnFromBehavior = (bool)($context['learn_from_behavior'] ?? false);
        $followedCategories = $context['followed_categories'] ?? [];
        $categoryAffinities = $context['category_affinities'] ?? [];
        $mediaAffinities = $context['media_affinities'] ?? [];
        $subscribedAuthors = $context['subscribed_authors'] ?? [];
        $subscribedThreads = $context['subscribed_threads'] ?? [];

        $catId = (int)($topic['category_id'] ?? 0);
        $authorId = (int)($topic['author_id'] ?? 0);
        $threadId = (int)($topic['thread_id'] ?? ($topic['id'] ?? 0));
        $mediaId = (int)($topic['media_id'] ?? 0);

        $explicitScore = in_array($catId, $followedCategories, true) ? 1.0 : 0.0;

        $behaviorScore = 0.0;
        if ($learnFromBehavior && isset($categoryAffinities[$catId])) {
            $rawAffinity = (float)$categoryAffinities[$catId];
            $behaviorScore = min(1.0, max(0.0, $rawAffinity / 10.0));
        }

        $mediaScore = 0.0;
        if ($mediaId > 0 && isset($mediaAffinities[$mediaId])) {
            $mediaScore = min(1.0, max(0.0, (float)$mediaAffinities[$mediaId] / 5.0));
        }

        $createdAt = !empty($topic['thread_created_at']) ? strtotime((string)$topic['thread_created_at']) : (!empty($topic['created_at']) ? strtotime((string)$topic['created_at']) : time());
        $ageHours = max(0, (time() - $createdAt) / 3600);
        $recencyScore = exp(-$ageHours / (7 * 24));

        $replies = max(0, (int)($topic['reply_count'] ?? ($topic['replies_count'] ?? 0)));
        $views = max(0, (int)($topic['view_count'] ?? ($topic['views'] ?? 0)));
        $likes = max(0, (int)($topic['like_count'] ?? ($topic['likes_count'] ?? 0)));
        $engagementWeight = ($replies * 3.0) + ($likes * 2.0) + ($views * 0.05);
        $engagementScore = min(1.0, log1p($engagementWeight) / log1p(500.0));

        $subScore = (in_array($authorId, $subscribedAuthors, true) || in_array($threadId, $subscribedThreads, true)) ? 1.0 : 0.0;

        if ($learnFromBehavior) {
            return (0.30 * $explicitScore)
                + (0.20 * $behaviorScore)
                + (0.15 * $mediaScore)
                + (0.15 * $recencyScore)
                + (0.10 * $engagementScore)
                + (0.10 * $subScore);
        }

        $normSum = 0.35 + 0.15 + 0.15 + 0.15 + 0.10;
        return ((0.35 / $normSum) * $explicitScore)
            + ((0.15 / $normSum) * $mediaScore)
            + ((0.15 / $normSum) * $recencyScore)
            + ((0.15 / $normSum) * $engagementScore)
            + ((0.10 / $normSum) * $subScore);
    }

    public function applyDiversityRanking(array $items, int $maxPerCategory = 3): array
    {
        $categoryCounts = [];
        $selected = [];
        $overflow = [];

        foreach ($items as $item) {
            $catId = (int)($item['category_id'] ?? 0);
            $currentCount = $categoryCounts[$catId] ?? 0;

            if ($currentCount < $maxPerCategory) {
                $selected[] = $item;
                $categoryCounts[$catId] = $currentCount + 1;
            } else {
                $overflow[] = $item;
            }
        }

        return array_merge($selected, $overflow);
    }
}
