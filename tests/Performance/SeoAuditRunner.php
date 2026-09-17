<?php

declare(strict_types=1);

namespace Tests\Performance;

final class SeoAuditRunner
{
    public function audit(string $url, string $html, int $statusCode, array $headers = []): array
    {
        $issues = [];
        $passed = true;

        if ($statusCode !== 200 && $statusCode !== 301 && $statusCode !== 302) {
            $issues[] = 'invalid_status_code:' . $statusCode;
            $passed = false;
        }

        $titleCount = substr_count($html, '<title>');
        if ($titleCount !== 1) {
            $issues[] = 'invalid_title_count:' . $titleCount;
            $passed = false;
        }

        $canonicalCount = substr_count($html, 'rel="canonical"');
        if ($canonicalCount > 1) {
            $issues[] = 'multiple_canonical_tags:' . $canonicalCount;
            $passed = false;
        }

        $descCount = substr_count($html, 'name="description"');
        if ($descCount > 1) {
            $issues[] = 'multiple_description_tags:' . $descCount;
            $passed = false;
        }

        $robotsCount = substr_count($html, 'name="robots"');
        if ($robotsCount > 1) {
            $issues[] = 'multiple_robots_tags:' . $robotsCount;
            $passed = false;
        }

        if (str_contains($html, '<script type="application/ld+json">')) {
            preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
            foreach ($matches[1] as $jsonString) {
                $decoded = json_decode(trim($jsonString), true);
                if (!is_array($decoded) || !isset($decoded['@context']) || !isset($decoded['@type'])) {
                    $issues[] = 'malformed_structured_data';
                    $passed = false;
                    break;
                }
            }
        }

        $score = max(0, 100 - (count($issues) * 15));

        return [
            'url' => $url,
            'passed' => $passed,
            'issues' => $issues,
            'score' => $score,
        ];
    }
}
