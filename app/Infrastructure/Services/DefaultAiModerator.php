<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\AiModeratorInterface;
use App\Database\Connection;
use PDO;
use Throwable;

class DefaultAiModerator implements AiModeratorInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function evaluateContent(string $content): array
    {
        $clean = trim($content);
        if ($clean === '') {
            return [
                'spam_score' => 0.0,
                'toxicity_score' => 0.0,
                'is_flagged' => false,
                'confidence' => 100.0,
                'reasons' => [],
            ];
        }

        $reasons = [];
        $spamScore = 0.0;
        $toxicityScore = 0.0;

        $linkCount = preg_match_all('/https?:\/\//i', $clean);
        if ($linkCount > 3) {
            $spamScore += min(50.0, (float)($linkCount * 15));
            $reasons[] = 'excessive_links';
        }

        if (preg_match('/(casino|viagra|free crypto|guaranteed profit|buy now cheap|telegram link)/i', $clean)) {
            $spamScore += 45.0;
            $reasons[] = 'spam_keywords';
        }

        $uppercaseCount = preg_match_all('/[A-Z]/', $clean);
        $totalChars = max(1, strlen($clean));
        if (($uppercaseCount / $totalChars) > 0.6 && strlen($clean) > 20) {
            $spamScore += 25.0;
            $toxicityScore += 20.0;
            $reasons[] = 'excessive_caps';
        }

        if (preg_match('/(fuck|shit|bitch|bastard|asshole|idiot|moron|scam)/i', $clean)) {
            $toxicityScore += 65.0;
            $reasons[] = 'profanity_detected';
        }

        $spamScore = min(100.0, max(0.0, $spamScore));
        $toxicityScore = min(100.0, max(0.0, $toxicityScore));
        $isFlagged = ($spamScore >= 70.0) || ($toxicityScore >= 60.0);

        return [
            'spam_score' => round($spamScore, 2),
            'toxicity_score' => round($toxicityScore, 2),
            'is_flagged' => $isFlagged,
            'confidence' => 95.0,
            'reasons' => $reasons,
        ];
    }

    public function isSpam(string $content, float $threshold = 70.0): bool
    {
        $eval = $this->evaluateContent($content);
        return $eval['spam_score'] >= $threshold;
    }

    public function isToxic(string $content, float $threshold = 60.0): bool
    {
        $eval = $this->evaluateContent($content);
        return $eval['toxicity_score'] >= $threshold;
    }

    public function quarantineIfSuspicious(int $postId, string $content): bool
    {
        $eval = $this->evaluateContent($content);
        if (!$eval['is_flagged']) {
            return false;
        }

        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare('UPDATE posts SET is_flagged = 1 WHERE id = :id');
            if ($stmt !== false) {
                $stmt->execute(['id' => $postId]);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}
