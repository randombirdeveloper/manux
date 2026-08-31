<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Database\Connection;
use PDO;
use Throwable;

class DefaultSimilarTopicFinder implements SimilarTopicFinderInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function findSimilar(string $title, int $limit = 5): array
    {
        $cleanTitle = trim($title);
        if (mb_strlen($cleanTitle, 'UTF-8') < 3) {
            return [];
        }

        $results = [];
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->query('SELECT id, title, slug, view_count, reply_count FROM threads ORDER BY id DESC LIMIT 200');
            if ($stmt !== false) {
                while ($row = $stmt->fetch()) {
                    $existingTitle = (string)$row['title'];
                    $score = $this->calculateSimilarity($cleanTitle, $existingTitle);
                    if ($score >= 35.0) {
                        $results[] = [
                            'id' => (int)$row['id'],
                            'title' => $existingTitle,
                            'slug' => (string)($row['slug'] ?? ''),
                            'similarity_score' => round($score, 1),
                            'reply_count' => (int)($row['reply_count'] ?? 0),
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
            return [];
        }

        usort($results, function (array $a, array $b): int {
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

        return ($percent * 0.6) + ($jaccard * 0.4);
    }
}
