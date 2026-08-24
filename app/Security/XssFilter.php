<?php

declare(strict_types=1);

namespace App\Security;

class XssFilter
{

    public static function sanitize(mixed $data): mixed
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = self::sanitize($value);
            }
            return $data;
        }

        if (is_string($data)) {
            $data = trim($data);
            $data = self::stripDangerousTagsAndAttributes($data);
            return htmlspecialchars($data, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
        }

        return $data;
    }

    public static function cleanHtml(string $html): string
    {
        $html = trim($html);
        return self::stripDangerousTagsAndAttributes($html);
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    private static function stripDangerousTagsAndAttributes(string $input): string
    {

        $dangerousTags = ['script', 'iframe', 'object', 'embed', 'style', 'applet', 'base', 'link'];
        foreach ($dangerousTags as $tag) {
            $input = preg_replace("/<{$tag}\b[^>]*>(.*?)<\/{$tag}>/is", '', $input);
            $input = preg_replace("/<{$tag}\b[^>]*\/?>/is", '', $input);
        }

        $input = preg_replace('/on[a-z]+\s*=\s*"[^"]*"/i', '', $input);
        $input = preg_replace("/on[a-z]+\s*=\s*'[^']*'/i", '', $input);
        $input = preg_replace('/on[a-z]+\s*=\s*[^ >]+/i', '', $input);

        $input = preg_replace('/javascript\s*:/i', '', $input);
        $input = preg_replace('/vbscript\s*:/i', '', $input);

        $input = preg_replace('/data\s*:\s*text\/html/i', '', $input);

        return $input;
    }
}

