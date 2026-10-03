<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\AiModeratorInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Domain\Entities\Report;
use App\Infrastructure\Persistence\DatabaseModerationRepository;
use App\Moderation\Adapters\RuleBasedModeratorAdapter;
use App\Moderation\DTO\ModerationVerdict;
use App\Moderation\Services\DataMasker;
use Throwable;

class DefaultAiModerator implements AiModeratorInterface
{
    private ?EntityStoreInterface $entityStore;
    private RuleBasedModeratorAdapter $ruleAdapter;
    private DatabaseModerationRepository $moderationRepo;

    public function __construct(
        EntityStoreInterface|Connection|null $entityStoreOrConnection = null,
        ?DatabaseModerationRepository $moderationRepo = null
    ) {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new \App\Database\EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = null;
        }

        $this->moderationRepo = $moderationRepo ?? (function_exists('app') && app()->has(DatabaseModerationRepository::class) ? app(DatabaseModerationRepository::class) : new DatabaseModerationRepository($entityStoreOrConnection instanceof Connection ? $entityStoreOrConnection : null));
        $this->ruleAdapter = new RuleBasedModeratorAdapter();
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

        $locale = \App\Domain\LocaleContext::get();
        $verdict = $this->ruleAdapter->moderate($clean, $locale);

        $reasons = [];
        foreach ($verdict->getMatchedRules() as $rule) {
            $reasons[] = $rule['rule_id'];
        }

        $negativeSignals = preg_match_all('/\b(hate|awful|terrible|worst|angry|stupid|useless|fraud)\b/i', $clean);
        $positiveSignals = preg_match_all('/\b(thanks|helpful|great|excellent|love|solved|useful)\b/i', $clean);
        $totalSignals = $positiveSignals + $negativeSignals;
        $sentimentScore = $totalSignals > 0 ? (($positiveSignals - $negativeSignals) / $totalSignals) * 100.0 : 0.0;
        $sentimentScore = max(-100.0, min(100.0, $sentimentScore));

        if ($sentimentScore <= -60.0 && !in_array('negative_sentiment', $reasons, true)) {
            $reasons[] = 'negative_sentiment';
        }

        $isFlagged = ($verdict->getSpamScore() >= 70.0) || ($verdict->getToxicityScore() >= 60.0);
        $confidence = min(99.0, 55.0 + count($reasons) * 12.0);
        $moderationAction = $isFlagged && $confidence >= 79.0 ? 'auto_flag' : (($verdict->getSpamScore() >= 40.0 || $verdict->getToxicityScore() >= 35.0) ? 'review' : 'allow');

        return [
            'spam_score' => round($verdict->getSpamScore(), 2),
            'toxicity_score' => round($verdict->getToxicityScore(), 2),
            'is_flagged' => $isFlagged,
            'sentiment_score' => round($sentimentScore, 2),
            'confidence' => round($confidence, 2),
            'moderation_action' => $moderationAction,
            'reasons' => $reasons,
            'verdict' => $verdict->toArray(),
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

    public function recordVerdict(string $contentType, int $contentId, int $userId, ModerationVerdict $verdict, string $tenantId = 'default'): int
    {
        $matchedJson = json_encode($verdict->getMatchedRules(), JSON_UNESCAPED_UNICODE);
        $matchedString = is_string($matchedJson) ? $matchedJson : '[]';

        return $this->moderationRepo->recordVerdict(
            $tenantId,
            $contentType,
            $contentId,
            $userId,
            $verdict->getVerdict(),
            $verdict->getConfidenceScore(),
            $matchedString,
            $verdict->getSuggestedAction()
        );
    }
}
