<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\AiModeratorInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Report;
use Throwable;

class DefaultAiModerator implements AiModeratorInterface
{
    private ?EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|\App\Database\Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof \App\Database\Connection) {
            $this->entityStore = new \App\Database\EntityManager($entityStoreOrConnection);
        } elseif (app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = null;
        }
    }

    public function evaluateContent(string $content): array
    {
        $clean = trim($content);
        if ($clean === '') {
            return [
                'spam_score' => 0.0,
                'toxicity_score' => 0.0,
                'is_flagged' => false,
                'sentiment_score' => 0.0,
                'confidence' => 100.0,
                'moderation_action' => 'allow',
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
        $negativeSignals = preg_match_all('/\b(hate|awful|terrible|worst|angry|stupid|useless|fraud)\b/i', $clean);
        $positiveSignals = preg_match_all('/\b(thanks|helpful|great|excellent|love|solved|useful)\b/i', $clean);
        $sentimentScore = max(-100.0, min(100.0, (($positiveSignals - $negativeSignals) / max(1, $positiveSignals + $negativeSignals)) * 100.0));
        if ($sentimentScore <= -60.0) {
            $toxicityScore = min(100.0, $toxicityScore + 20.0);
            $reasons[] = 'negative_sentiment';
        }
        $isFlagged = ($spamScore >= 70.0) || ($toxicityScore >= 60.0);
        $confidence = min(99.0, 55.0 + count($reasons) * 12.0);
        $moderationAction = $isFlagged && $confidence >= 79.0 ? 'auto_flag' : (($spamScore >= 40.0 || $toxicityScore >= 35.0) ? 'review' : 'allow');

        return [
            'spam_score' => round($spamScore, 2),
            'toxicity_score' => round($toxicityScore, 2),
            'is_flagged' => $isFlagged,
            'sentiment_score' => round($sentimentScore, 2),
            'confidence' => round($confidence, 2),
            'moderation_action' => $moderationAction,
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
            if ($this->entityStore !== null) {
                $report = new Report();
                $report->reporter_id = 0;
                $report->target_type = 'post';
                $report->target_id = $postId;
                $report->reason = 'AI automated moderation: ' . implode(', ', $eval['reasons']);
                $report->setStatus(\App\Domain\Enums\ReportStatus::PENDING);
                $report->created_at = date('Y-m-d H:i:s');
                $this->entityStore->persist($report);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}
