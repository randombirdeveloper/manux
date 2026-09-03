<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Database\Connection;
use PDO;
use Throwable;
use App\Search\SemanticTextVectorizer;

class DefaultSimilarTopicFinder implements SimilarTopicFinderInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null, private readonly ?SemanticTextVectorizer $vectorizer = null)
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
            $stmt = $pdo->query('SELECT t.id, t.title, t.slug, t.views, COUNT(p.id) AS reply_count FROM threads t LEFT JOIN posts p ON p.thread_id = t.id AND p.deleted_at IS NULL WHERE t.deleted_at IS NULL GROUP BY t.id, t.title, t.slug, t.views ORDER BY t.id DESC LIMIT 200');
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

        $lexical = ($percent * 0.6) + ($jaccard * 0.4);
        $semantic = ($this->vectorizer ?? new SemanticTextVectorizer())->similarity($source, $target);
        return ($lexical * 0.55) + ($semantic * 0.45);
    }
}
