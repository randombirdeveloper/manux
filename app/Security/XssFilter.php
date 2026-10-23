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
        $stripped = self::stripDangerousTagsAndAttributes($html);
        return (new \App\Infrastructure\Services\Markdown\RichContentSanitizer())->sanitize($stripped);
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    private static function stripDangerousTagsAndAttributes(string $input): string
    {

        $dangerousTags = [
            'script', 'iframe', 'object', 'embed', 'style', 'applet', 'base', 'link',
            'meta', 'head', 'html', 'body', 'form', 'input', 'button', 'textarea',
            'select', 'option', 'template', 'xml', 'frame', 'frameset', 'bgsound',
        ];

        foreach ($dangerousTags as $tag) {
            $input = (string)preg_replace("/<{$tag}\b[^>]*>(.*?)<\/{$tag}>/is", '', $input);
            $input = (string)preg_replace("/<{$tag}\b[^>]*\/?>/is", '', $input);
        }

        $input = (string)preg_replace('/on[a-z]+\s*=\s*"[^"]*"/i', '', $input);
        $input = (string)preg_replace("/on[a-z]+\s*=\s*'[^']*'/i", '', $input);
        $input = (string)preg_replace('/on[a-z]+\s*=\s*[^ >]+/i', '', $input);

        $input = (string)preg_replace('/javascript\s*:/i', '', $input);
        $input = (string)preg_replace('/vbscript\s*:/i', '', $input);
        $input = (string)preg_replace('/data\s*:\s*text\/html/i', '', $input);
        $input = (string)preg_replace('/data\s*:\s*text\/scripting/i', '', $input);
        $input = (string)preg_replace('/data\s*:\s*application\/javascript/i', '', $input);
        $input = (string)preg_replace('/data\s*:\s*application\/ecmascript/i', '', $input);

        $input = (string)preg_replace('/srcdoc\s*=\s*"[^"]*"/i', '', $input);
        $input = (string)preg_replace('/formaction\s*=\s*"[^"]*"/i', '', $input);
        $input = (string)preg_replace('/\bautofocus\b/i', '', $input);

        $input = (string)preg_replace_callback('/style\s*=\s*"(.*?)"/is', function ($matches) {
            $style = (string)$matches[1];
            $style = (string)preg_replace('/expression\s*\(.*?\)/is', '', $style);
            $style = (string)preg_replace('/-moz-binding\s*:.*?;?/is', '', $style);
            $style = (string)preg_replace('/behavior\s*:.*?;?/is', '', $style);
            $style = (string)preg_replace('/url\s*\(\s*["\']?\s*javascript:[^)]*["\']?\s*\)/is', '', $style);
            return 'style="' . trim($style) . '"';
        }, $input);

        return $input;
    }
}
