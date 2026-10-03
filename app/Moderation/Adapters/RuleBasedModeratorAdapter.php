<?php

declare(strict_types=1);

namespace App\Moderation\Adapters;

use App\Moderation\Contracts\AiModeratorAdapterInterface;
use App\Moderation\DTO\ModerationVerdict;

final class RuleBasedModeratorAdapter implements AiModeratorAdapterInterface
{
    private array $profanityPatterns = [
        'en' => ['fuck', 'shit', 'bitch', 'bastard', 'asshole', 'idiot', 'moron', 'scam', 'retard'],
        'tr' => ['orospu', 'piç', 'sik', 'yarrak', 'amcık', 'göt', 'salak', 'aptal', 'şerefsiz', 'dolandırıcı', 'kumar'],
        'de' => ['arschloch', 'scheiße', 'hurensohn', 'schlampe', 'idiot', 'wichser', 'betrug', 'dummkopf'],
    ];

    private array $spamKeywords = [
        'en' => ['casino', 'viagra', 'free crypto', 'guaranteed profit', 'buy now cheap', 'telegram link', 'whatsapp group'],
        'tr' => ['canlı bahis', 'güvenilir casino', 'bedava kripto', 'hemen kazan', 'whatsapp grubu', 'telegram kanalı'],
        'de' => ['online casino', 'gratis krypto', 'garantierter gewinn', 'jetzt billig kaufen', 'telegram link'],
    ];

    public function moderate(string $text, string $locale = 'en', array $context = []): ModerationVerdict
    {
        $normalizedLocale = strtolower(substr($locale, 0, 2));
        if (!isset($this->profanityPatterns[$normalizedLocale])) {
            $normalizedLocale = 'en';
        }

        $clean = trim($text);
        if ($clean === '') {
            return new ModerationVerdict('approved', 100.0, 0.0, 0.0, [], 'allow');
        }

        $normalized = $this->normalizeText($clean);

        $matchedRules = [];
        $spamScore = 0.0;
        $toxicityScore = 0.0;

        $linkCount = preg_match_all('/https?:\/\//i', $clean);
        if ($linkCount > 3) {
            $score = min(50.0, (float)($linkCount * 15.0));
            $spamScore += $score;
            $matchedRules[] = [
                'category' => 'spam',
                'rule_id' => 'excessive_links',
                'score' => $score,
                'description_key' => 'ai_moderation.rules.excessive_links',
                'snippet' => 'links_count:' . $linkCount,
            ];
        }

        $uppercaseCount = preg_match_all('/[A-Z]/', $clean);
        $totalChars = max(1, strlen($clean));
        if (($uppercaseCount / $totalChars) > 0.6 && strlen($clean) > 20) {
            $spamScore += 20.0;
            $toxicityScore += 20.0;
            $matchedRules[] = [
                'category' => 'format',
                'rule_id' => 'excessive_caps',
                'score' => 20.0,
                'description_key' => 'ai_moderation.rules.excessive_caps',
            ];
        }

        $spamTerms = array_merge($this->spamKeywords['en'], $this->spamKeywords[$normalizedLocale] ?? []);
        $uniqueSpamTerms = array_unique($spamTerms);
        foreach ($uniqueSpamTerms as $term) {
            if (stripos($normalized, $term) !== false || stripos($clean, $term) !== false) {
                $spamScore += 45.0;
                $matchedRules[] = [
                    'category' => 'spam',
                    'rule_id' => 'spam_keyword_match',
                    'score' => 45.0,
                    'description_key' => 'ai_moderation.rules.spam_keyword_match',
                    'snippet' => $term,
                ];
                break;
            }
        }

        $profanityTerms = array_merge($this->profanityPatterns['en'], $this->profanityPatterns[$normalizedLocale] ?? []);
        $uniqueProfanity = array_unique($profanityTerms);
        foreach ($uniqueProfanity as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/iu', $normalized) || preg_match('/\b' . preg_quote($word, '/') . '\b/iu', $clean)) {
                $toxicityScore += 65.0;
                $matchedRules[] = [
                    'category' => 'toxicity',
                    'rule_id' => 'profanity_detected',
                    'score' => 65.0,
                    'description_key' => 'ai_moderation.rules.profanity_detected',
                    'snippet' => $word,
                ];
                break;
            }
        }

        $spamScore = min(100.0, max(0.0, $spamScore));
        $toxicityScore = min(100.0, max(0.0, $toxicityScore));

        $confidence = min(99.0, 50.0 + count($matchedRules) * 15.0);

        if ($toxicityScore >= 80.0 || $spamScore >= 80.0) {
            $verdict = 'rejected';
            $action = 'auto_delete';
        } elseif ($toxicityScore >= 60.0 || $spamScore >= 60.0) {
            $verdict = 'quarantined';
            $action = 'quarantine';
        } elseif ($toxicityScore >= 35.0 || $spamScore >= 40.0) {
            $verdict = 'flagged';
            $action = 'review';
        } else {
            $verdict = 'approved';
            $action = 'allow';
        }

        return new ModerationVerdict(
            $verdict,
            $confidence,
            $spamScore,
            $toxicityScore,
            $matchedRules,
            $action
        );
    }

    private function normalizeText(string $text): string
    {
        $substitutions = [
            '@' => 'a',
            '4' => 'a',
            '0' => 'o',
            '1' => 'i',
            '!' => 'i',
            '|' => 'i',
            '3' => 'e',
            '$' => 's',
            '5' => 's',
            '7' => 't',
            '+' => 't',
        ];

        $lowered = mb_strtolower($text, 'UTF-8');
        return strtr($lowered, $substitutions);
    }
}
