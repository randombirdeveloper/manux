<?php

declare(strict_types=1);

namespace App\Moderation\DTO;

final class ModerationVerdict
{
    private string $verdict;
    private float $confidenceScore;
    private float $spamScore;
    private float $toxicityScore;
    private array $matchedRules;
    private string $suggestedAction;

    public function __construct(
        string $verdict = 'approved',
        float $confidenceScore = 100.0,
        float $spamScore = 0.0,
        float $toxicityScore = 0.0,
        array $matchedRules = [],
        string $suggestedAction = 'allow'
    ) {
        $this->verdict = $verdict;
        $this->confidenceScore = max(0.0, min(100.0, $confidenceScore));
        $this->spamScore = max(0.0, min(100.0, $spamScore));
        $this->toxicityScore = max(0.0, min(100.0, $toxicityScore));
        $this->matchedRules = $matchedRules;
        $this->suggestedAction = $suggestedAction;
    }

    public function getVerdict(): string
    {
        return $this->verdict;
    }

    public function getConfidenceScore(): float
    {
        return $this->confidenceScore;
    }

    public function getSpamScore(): float
    {
        return $this->spamScore;
    }

    public function getToxicityScore(): float
    {
        return $this->toxicityScore;
    }

    public function getMatchedRules(): array
    {
        return $this->matchedRules;
    }

    public function getSuggestedAction(): string
    {
        return $this->suggestedAction;
    }

    public function isApproved(): bool
    {
        return $this->verdict === 'approved';
    }

    public function isFlagged(): bool
    {
        return $this->verdict === 'flagged';
    }

    public function isQuarantined(): bool
    {
        return $this->verdict === 'quarantined';
    }

    public function isRejected(): bool
    {
        return $this->verdict === 'rejected';
    }

    public function toArray(): array
    {
        return [
            'verdict' => $this->verdict,
            'confidence_score' => round($this->confidenceScore, 2),
            'spam_score' => round($this->spamScore, 2),
            'toxicity_score' => round($this->toxicityScore, 2),
            'matched_rules' => $this->matchedRules,
            'suggested_action' => $this->suggestedAction,
            'is_flagged' => $this->isFlagged(),
            'is_quarantined' => $this->isQuarantined(),
        ];
    }
}
