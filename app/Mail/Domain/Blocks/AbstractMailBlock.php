<?php

declare(strict_types=1);

namespace App\Mail\Domain\Blocks;

use App\Mail\Domain\Contracts\MailBlockInterface;
use App\Mail\Domain\ValueObjects\MailContext;

abstract class AbstractMailBlock implements MailBlockInterface
{
    public function validate(array $props): array
    {
        return [];
    }

    protected function sanitizeHtml(string $html): string
    {
        $allowedTags = '<b><strong><i><em><u><a><p><br><ul><ol><li><h1><h2><h3><h4><h5><h6><span><blockquote><code>';
        $cleaned = strip_tags($html, $allowedTags);
        $cleaned = (new \App\Infrastructure\Services\Markdown\RichContentSanitizer())->sanitize($cleaned);
        $cleaned = (string)preg_replace('/<a\b(?![^>]*\btarget=)[^>]*>/i', '$0 target="_blank"', $cleaned);
        $cleaned = (string)preg_replace('/href=[\'"]javascript:[^\'"]*[\'"]/i', 'href="#"', $cleaned);

        return $cleaned;
    }

    protected function sanitizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || preg_match('/^(?:javascript|vbscript|data)\s*:/i', preg_replace('/[\x00-\x20]+/', '', $url) ?? '') === 1) {
            return '#';
        }
        return $url;
    }

    protected function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
