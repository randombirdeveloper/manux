<?php

declare(strict_types=1);

namespace App\Seo;

final class UgcLinkProcessor
{
    private string $internalHost;

    public function __construct(string $forumBaseUrl = '')
    {
        $url = $forumBaseUrl !== '' ? $forumBaseUrl : (function_exists('site_url') ? site_url('') : 'http://localhost');
        $this->internalHost = strtolower((string)parse_url($url, PHP_URL_HOST));
    }

    public function process(string $html): string
    {
        if (!str_contains($html, '<a')) {
            return $html;
        }

        return (string)preg_replace_callback('/<a\s+([^>]*?)>/i', function (array $matches): string {
            $tagAttrs = $matches[1];

            if (!preg_match('/href=([\'"])(.*?)\1/i', $tagAttrs, $hrefMatch)) {
                return $matches[0];
            }

            $url = $hrefMatch[2];
            $scheme = parse_url($url, PHP_URL_SCHEME);
            if ($scheme !== 'http' && $scheme !== 'https') {
                return $matches[0];
            }

            $host = strtolower((string)parse_url($url, PHP_URL_HOST));
            if ($host === '' || $host === $this->internalHost) {
                return $matches[0];
            }

            $existingRel = '';
            if (preg_match('/rel=([\'"])(.*?)\1/i', $tagAttrs, $relMatch)) {
                $existingRel = $relMatch[2];
            }

            $relParts = array_filter(explode(' ', strtolower($existingRel)));
            foreach (['nofollow', 'ugc', 'noopener'] as $requiredRel) {
                if (!in_array($requiredRel, $relParts, true)) {
                    $relParts[] = $requiredRel;
                }
            }
            $newRel = implode(' ', $relParts);

            if ($existingRel !== '') {
                $newAttrs = (string)preg_replace('/rel=([\'"])(.*?)\1/i', 'rel="' . $newRel . '"', $tagAttrs);
            } else {
                $newAttrs = $tagAttrs . ' rel="' . $newRel . '"';
            }

            return '<a ' . trim($newAttrs) . '>';
        }, $html);
    }
}
