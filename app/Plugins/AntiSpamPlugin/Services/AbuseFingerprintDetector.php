<?php

declare(strict_types=1);

namespace App\Plugins\AntiSpamPlugin\Services;

final class AbuseFingerprintDetector
{
    private array $suspiciousUserAgents = [
        'curl', 'wget', 'python-requests', 'scrapy', 'sqlmap', 'nikto',
        'headlesschrome', 'phantomjs', 'selenium', 'puppeteer', 'postmanruntime',
    ];

    public function generateFingerprint(string $ip, string $userAgent, array $headers = []): string
    {
        $payload = implode('|', [
            $ip,
            strtolower(trim($userAgent)),
            $headers['accept-language'] ?? '',
            $headers['accept-encoding'] ?? '',
        ]);

        return hash('sha256', $payload);
    }

    public function isSuspiciousUserAgent(string $userAgent): bool
    {
        $normalized = strtolower(trim($userAgent));
        if ($normalized === '') {
            return true;
        }

        foreach ($this->suspiciousUserAgents as $pattern) {
            if (str_contains($normalized, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public function detectAbuseScore(string $ip, string $userAgent, string $content = '', int $postCountLastHour = 0): int
    {
        $score = 0;

        if ($this->isSuspiciousUserAgent($userAgent)) {
            $score += 40;
        }

        if ($postCountLastHour > 20) {
            $score += 35;
        } elseif ($postCountLastHour > 10) {
            $score += 15;
        }

        $linkCount = preg_match_all('/https?:\/\//i', $content);
        if ($linkCount > 5) {
            $score += 30;
        } elseif ($linkCount > 2) {
            $score += 15;
        }

        if (preg_match('/(casino|viagra|crypto|free-spins|telegram\.me|whatsapp\.com)/i', $content)) {
            $score += 50;
        }

        return min(100, $score);
    }

    public function calculateAbuseScore(string $userAgent, string $content = ''): int
    {
        return $this->detectAbuseScore('127.0.0.1', $userAgent, $content);
    }
}
