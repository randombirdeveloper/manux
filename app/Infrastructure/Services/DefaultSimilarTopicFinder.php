<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Search\SemanticTextVectorizer;
use Throwable;

class DefaultSimilarTopicFinder implements SimilarTopicFinderInterface
{
    private EntityStoreInterface $em;

    public function __construct(
        ?Connection $connection = null,
        private readonly ?SemanticTextVectorizer $vectorizer = null,
        ?EntityStoreInterface $em = null
    ) {
        if ($em !== null) {
            $this->em = $em;
        } elseif ($connection !== null) {
            $this->em = new EntityManager($connection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        } else {
            $this->em = new EntityManager();
        }
    }

    public function findSimilar(string $title, int $limit = 5): array
    {
        $cleanTitle = trim(localized_value($title));
        if (mb_strlen($cleanTitle, 'UTF-8') < 3) {
            return [];
        }

        $results = [];
        try {
            $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 200);
            $threadIds = array_values(array_filter(
                array_map(static fn (Thread $t): int => (int)($t->id ?? 0), $threads),
                static fn (int $id): bool => $id > 0
            ));

            $replyCounts = !empty($threadIds)
                ? $this->em->countGroupedBy(Post::class, 'thread_id', ['thread_id' => $threadIds])
                : [];

            foreach ($threads as $thread) {
                $existingTitle = localized_value((string)$thread->title);
                $score = $this->calculateSimilarity($cleanTitle, $existingTitle);
                if ($score >= 35.0) {
                    $tid = (int)$thread->id;
                    $results[] = [
                        'id' => $tid,
                        'title' => $existingTitle,
                        'slug' => (string)$thread->slug,
                        'similarity_score' => round($score, 1),
                        'reply_count' => (int)($replyCounts[$tid] ?? 0),
                    ];
                }
            }
        } catch (Throwable) {
            return [];
        }

        usort($results, static function (array $a, array $b): int {
            return ($b['similarity_score'] <=> $a['similarity_score']);
        });

        return array_slice($results, 0, $limit);
    }

    public function calculateSimilarity(string $source, string $target): float
    {
        $s = mb_strtolower(trim($source), 'UTF-8');
        $t = mb_strtolower(trim($target), 'UTF-8');

        if ($s === $t) {
            return 100.0;
        }

        similar_text($s, $t, $percent);

        $sWords = array_filter(explode(' ', preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s) ?? ''));
        $tWords = array_filter(explode(' ', preg_replace('/[^\p{L}\p{N}]+/u', ' ', $t) ?? ''));

        $intersection = array_intersect($sWords, $tWords);
        $union = array_unique(array_merge($sWords, $tWords));

        $jaccard = !empty($union) ? (count($intersection) / count($union)) * 100.0 : 0.0;

        $lexical = ($percent * 0.6) + ($jaccard * 0.4);
        $semantic = ($this->vectorizer ?? new SemanticTextVectorizer())->similarity($source, $target);
        return ($lexical * 0.55) + ($semantic * 0.45);
    }
}
