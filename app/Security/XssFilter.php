<?php

declare(strict_types=1);

namespace App\Security;

class XssFilter
{
    /**
     * Recursively sanitize strings/arrays for XSS protection.
     */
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

    /**
     * Clean rich HTML text while preserving basic safe tags if needed.
     */
    public static function cleanHtml(string $html): string
    {
        $html = trim($html);
        return self::stripDangerousTagsAndAttributes($html);
    }

    /**
     * Escape output for safe embedding in HTML templates.
     */
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    private static function stripDangerousTagsAndAttributes(string $input): string
    {
        // Strip script, iframe, object, embed, style, applet, base, link tags and their contents
        $dangerousTags = ['script', 'iframe', 'object', 'embed', 'style', 'applet', 'base', 'link'];
        foreach ($dangerousTags as $tag) {
            $input = preg_replace("/<{$tag}\b[^>]*>(.*?)<\/{$tag}>/is", '', $input);
            $input = preg_replace("/<{$tag}\b[^>]*\/?>/is", '', $input);
        }

        // Strip inline JS event handlers (onerror=, onload=, onclick=, etc.)
        $input = preg_replace('/on[a-z]+\s*=\s*"[^"]*"/i', '', $input);
        $input = preg_replace("/on[a-z]+\s*=\s*'[^']*'/i", '', $input);
        $input = preg_replace('/on[a-z]+\s*=\s*[^ >]+/i', '', $input);

        // Strip javascript: and vbscript: URIs
        $input = preg_replace('/javascript\s*:/i', '', $input);
        $input = preg_replace('/vbscript\s*:/i', '', $input);

        // Strip dangerous data URIs (data:text/html)
        $input = preg_replace('/data\s*:\s*text\/html/i', '', $input);

        return $input;
    }
}
