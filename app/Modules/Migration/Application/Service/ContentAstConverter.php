<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;

final class ContentAstConverter
{
    public function __construct(
        private readonly ?MigrationIdMapRepositoryInterface $idMapper = null
    ) {
    }

    public function convert(string $content, ?string $runUuid = null): array
    {
        $unknownTags = [];
        $text = $content;

        $text = str_replace(["\r\n", "\r"], "\n", $text);

        $text = (string)preg_replace_callback('/\[attach(?:=(\w+))?\](\d+)\[\/attach\]/i', function (array $matches) use ($runUuid): string {
            $sourceId = $matches[2];
            $targetId = ($this->idMapper !== null && $runUuid !== null)
                ? $this->idMapper->findTargetId($runUuid, 'attachment', $sourceId)
                : null;
            $attachmentId = $targetId ?? $sourceId;
            return "![attachment](/api/v1/attachments/{$attachmentId})";
        }, $text);

        $text = (string)preg_replace('/\[b\](.*?)\[\/b\]/is', '**$1**', $text);
        $text = (string)preg_replace('/\[i\](.*?)\[\/i\]/is', '*$1*', $text);
        $text = (string)preg_replace('/\[u\](.*?)\[\/u\]/is', '$1', $text);
        $text = (string)preg_replace('/\[s\](.*?)\[\/s\]/is', '~~$1~~', $text);

        $text = (string)preg_replace('/\[url=(https?:\/\/[^\]]+)\](.*?)\[\/url\]/is', '[$2]($1)', $text);
        $text = (string)preg_replace('/\[url\](https?:\/\/[^\]]+)\[\/url\]/is', '[$1]($1)', $text);

        $text = (string)preg_replace('/\[img\](https?:\/\/[^\]]+)\[\/img\]/is', '![]($1)', $text);

        $text = (string)preg_replace_callback('/\[quote(?:=([^\]]+))?\](.*?)\[\/quote\]/is', function (array $matches): string {
            $author = !empty($matches[1]) ? trim(trim($matches[1]), '"\'') : '';
            $body = trim($matches[2]);
            $lines = explode("\n", $body);
            $quoted = implode("\n> ", $lines);
            return $author !== '' ? "> **{$author}:**\n> {$quoted}\n\n" : "> {$quoted}\n\n";
        }, $text);

        $text = (string)preg_replace_callback('/\[code(?:=([a-zA-Z0-9_\-]+))?\](.*?)\[\/code\]/is', function (array $matches): string {
            $lang = !empty($matches[1]) ? strtolower(trim($matches[1])) : '';
            $code = trim($matches[2]);
            return "\n```{$lang}\n{$code}\n```\n";
        }, $text);

        $text = (string)preg_replace('/\[spoiler(?:=([^\]]*))?\](.*?)\[\/spoiler\]/is', '>! $2', $text);

        $text = (string)preg_replace('/\[color=[^\]]+\](.*?)\[\/color\]/is', '$1', $text);
        $text = (string)preg_replace('/\[size=[^\]]+\](.*?)\[\/size\]/is', '$1', $text);
        $text = (string)preg_replace('/\[font=[^\]]+\](.*?)\[\/font\]/is', '$1', $text);
        $text = (string)preg_replace('/\[align=[^\]]+\](.*?)\[\/align\]/is', '$1', $text);

        $text = (string)preg_replace_callback('/\[list(?:=([1aAiI]))?\](.*?)\[\/list\]/is', function (array $matches): string {
            $isOrdered = !empty($matches[1]);
            $inner = $matches[2] ?? '';
            $rawItems = preg_split('/\[\*\]/i', $inner);
            $items = is_array($rawItems) ? $rawItems : [];
            $out = [];
            $num = 1;
            foreach ($items as $item) {
                $cleaned = trim($item);
                if ($cleaned === '') {
                    continue;
                }
                $out[] = $isOrdered ? "{$num}. {$cleaned}" : "- {$cleaned}";
                $num++;
            }
            return implode("\n", $out) . "\n";
        }, $text);

        $text = (string)preg_replace('/\[video=youtube;([^\]]+)\]/i', 'https://www.youtube.com/watch?v=$1', $text);

        $text = (string)preg_replace_callback('/\[([a-zA-Z0-9_\-]+)(?:=[^\]]+)?\](.*?)\[\/\1\]/is', function (array $matches) use (&$unknownTags): string {
            $tag = $matches[1];
            $unknownTags[] = $tag;
            return $matches[2];
        }, $text);

        $text = (string)preg_replace('/<(strong|b)>(.*?)<\/\1>/is', '**$2**', $text);
        $text = (string)preg_replace('/<(em|i)>(.*?)<\/\1>/is', '*$2*', $text);
        $text = (string)preg_replace('/<(strike|del|s)>(.*?)<\/\1>/is', '~~$2~~', $text);
        $text = (string)preg_replace('/<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', '[$2]($1)', $text);
        $text = (string)preg_replace('/<img\s+[^>]*src=["\']([^"\']+)["\'][^>]*\/?>/is', '![]($1)', $text);
        $text = (string)preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = (string)preg_replace('/<p>(.*?)<\/p>/is', "$1\n\n", $text);
        $text = (string)preg_replace('/<blockquote>(.*?)<\/blockquote>/is', "> $1\n\n", $text);
        $text = (string)preg_replace('/<pre><code>(.*?)<\/code><\/pre>/is', "```\n$1\n```", $text);
        $text = (string)preg_replace('/<code>(.*?)<\/code>/is', '`$1`', $text);

        $text = strip_tags($text);

        return [
            'markdown' => trim($text),
            'unknown_tags' => array_values(array_unique($unknownTags)),
        ];
    }
}
