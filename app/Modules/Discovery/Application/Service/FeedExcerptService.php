<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

class FeedExcerptService
{
    private const DEFAULT_MAX_LENGTH = 320;
    private const MIN_LENGTH = 160;
    private const MAX_LENGTH = 800;

    public function generateExcerpt(string $rawContent, int $maxLength = self::DEFAULT_MAX_LENGTH): string
    {
        $limit = max(self::MIN_LENGTH, min(self::MAX_LENGTH, $maxLength));

        if (trim($rawContent) === '') {
            return '';
        }

        $text = $rawContent;

        
        $text = (string)preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $text);
        $text = (string)preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $text);
        $text = (string)preg_replace('/<iframe\b[^>]*>(.*?)<\/iframe>/is', '', $text);

        
        $text = (string)preg_replace('/\[(hide|hidden|spoiler|secret)\b[^\]]*\].*?\[\/\1\]/is', '', $text);
        $text = (string)preg_replace('/<div\b[^>]*class=["\'][^"\']*(?:hidden|spoiler)[^"\']*["\'][^>]*>.*?<\/div>/is', '', $text);

        
        $text = (string)preg_replace('/\[quote\b[^\]]*\].*?\[\/quote\]/is', '', $text);
        $text = (string)preg_replace('/<blockquote\b[^>]*>.*?<\/blockquote>/is', '', $text);

        
        $text = (string)preg_replace('/\[code\b[^\]]*\].*?\[\/code\]/is', '', $text);
        $text = (string)preg_replace('/<pre\b[^>]*>.*?<\/pre>/is', '', $text);

        
        $text = (string)preg_replace('/\[(img|video|media|audio|attach)\b[^\]]*\].*?\[\/\1\]/is', '', $text);
        $text = (string)preg_replace('/\[(img|video|media|audio|attach)\b[^\]]*\/\]/is', '', $text);
        $text = (string)preg_replace('/<img\b[^>]*>/is', '', $text);

        
        $text = strip_tags($text);

        
        $text = (string)preg_replace('/\[\/?[a-z0-9_=:-]+[^\]]*\]/i', '', $text);

        
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string)preg_replace('/\s+/u', ' ', $text);
        $text = trim($text);

        
        if (mb_strlen($text, 'UTF-8') <= $limit) {
            return $text;
        }

        $sub = mb_substr($text, 0, $limit, 'UTF-8');
        $lastSpace = mb_strrpos($sub, ' ', 0, 'UTF-8');
        if ($lastSpace !== false && $lastSpace > (int)($limit * 0.75)) {
            $sub = mb_substr($sub, 0, $lastSpace, 'UTF-8');
        }

        return rtrim($sub, " \t\n\r\0\x0B.,:;!?") . '...';
    }
}
