<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Markdown;

final class HtmlToMarkdownConverter
{
    public static function convert(string $html): string
    {
        $content = trim($html);
        if ($content === '' || !str_contains($content, '<') || !str_contains($content, '>')) {
            return $content;
        }

        $content = str_replace(["\r\n", "\r"], "\n", $content);

        $codeBlocks = [];
        $content = preg_replace_callback(
            '/<pre[^>]*><code(?:\s+class="[^"]*language-([^"\s]+)[^"]*")?[^>]*>([\s\S]*?)<\/code><\/pre>/i',
            static function (array $matches) use (&$codeBlocks): string {
                $idx = count($codeBlocks);
                $lang = !empty($matches[1]) ? trim($matches[1]) : '';
                $code = html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $codeBlocks[$idx] = "```{$lang}\n" . trim($code) . "\n```";
                return "___CODE_BLOCK_{$idx}___";
            },
            $content
        ) ?? $content;

        $content = preg_replace_callback(
            '/<pre[^>]*>([\s\S]*?)<\/pre>/i',
            static function (array $matches) use (&$codeBlocks): string {
                $idx = count($codeBlocks);
                $code = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $codeBlocks[$idx] = "```\n" . trim($code) . "\n```";
                return "___CODE_BLOCK_{$idx}___";
            },
            $content
        ) ?? $content;

        $inlineCodes = [];
        $content = preg_replace_callback(
            '/<code[^>]*>([\s\S]*?)<\/code>/i',
            static function (array $matches) use (&$inlineCodes): string {
                $idx = count($inlineCodes);
                $code = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $inlineCodes[$idx] = '`' . trim($code) . '`';
                return "___INLINE_CODE_{$idx}___";
            },
            $content
        ) ?? $content;

        $content = self::convertTables($content);
        $content = self::convertSpoilers($content);
        $content = self::convertBlockquotes($content);
        $content = self::convertHeadings($content);
        $content = self::convertLists($content);

        $content = preg_replace('/<(?:b|strong)[^>]*>([\s\S]*?)<\/(?:b|strong)>/i', '**$1**', $content) ?? $content;
        $content = preg_replace('/<(?:i|em)[^>]*>([\s\S]*?)<\/(?:i|em)>/i', '*$1*', $content) ?? $content;
        $content = preg_replace('/<u[^>]*>([\s\S]*?)<\/u>/i', '[u]$1[/u]', $content) ?? $content;
        $content = preg_replace('/<(?:s|strike|del)[^>]*>([\s\S]*?)<\/(?:s|strike|del)>/i', '~~$1~~', $content) ?? $content;

        $content = preg_replace_callback(
            '/<a\s+[^>]*href="([^"]+)"[^>]*>([\s\S]*?)<\/a>/i',
            static function (array $matches): string {
                $href = trim($matches[1]);
                $text = trim(strip_tags($matches[2]));
                if ($text === '') {
                    $text = $href;
                }
                return "[{$text}]({$href})";
            },
            $content
        ) ?? $content;

        $content = preg_replace_callback(
            '/<img\s+[^>]*src="([^"]+)"[^>]*alt="([^"]*)"[^>]*>/i',
            static function (array $matches): string {
                $src = trim($matches[1]);
                $alt = trim($matches[2]);
                return "![{$alt}]({$src})";
            },
            $content
        ) ?? $content;

        $content = preg_replace_callback(
            '/<img\s+[^>]*src="([^"]+)"[^>]*>/i',
            static function (array $matches): string {
                $src = trim($matches[1]);
                return "![]({$src})";
            },
            $content
        ) ?? $content;

        $content = preg_replace('/<hr\s*\/?>/i', "\n\n---\n\n", $content) ?? $content;
        $content = preg_replace('/<br\s*\/?>/i', "\n", $content) ?? $content;
        $content = preg_replace_callback(
            '/<(?:p|div)\s+[^>]*(?:text-align:\s*(left|center|right|justify)|align="?(left|center|right|justify)"?)[^>]*>([\s\S]*?)<\/(?:p|div)>/i',
            static function (array $matches): string {
                $dir = strtolower($matches[1] !== '' ? $matches[1] : $matches[2]);
                $text = trim($matches[3]);
                return "<p style=\"text-align: {$dir};\">{$text}</p>\n\n";
            },
            $content
        ) ?? $content;
        $content = preg_replace('/<p[^>]*>([\s\S]*?)<\/p>/i', "$1\n\n", $content) ?? $content;
        $content = preg_replace('/<div[^>]*>([\s\S]*?)<\/div>/i', "$1\n", $content) ?? $content;

        $content = strip_tags($content);
        $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        foreach ($codeBlocks as $idx => $codeBlock) {
            $content = str_replace("___CODE_BLOCK_{$idx}___", "\n\n" . $codeBlock . "\n\n", $content);
        }

        foreach ($inlineCodes as $idx => $inlineCode) {
            $content = str_replace("___INLINE_CODE_{$idx}___", $inlineCode, $content);
        }

        $content = preg_replace("/\n{3,}/", "\n\n", $content) ?? $content;

        return trim($content);
    }

    private static function convertHeadings(string $content): string
    {
        for ($i = 6; $i >= 1; $i--) {
            $hashes = str_repeat('#', $i);
            $content = preg_replace_callback(
                "/<h{$i}[^>]*>([\s\S]*?)<\/h{$i}>/i",
                static function (array $matches) use ($hashes): string {
                    $text = trim(strip_tags($matches[1]));
                    return "\n\n{$hashes} {$text}\n\n";
                },
                $content
            ) ?? $content;
        }

        return $content;
    }

    private static function convertBlockquotes(string $content): string
    {
        return preg_replace_callback(
            '/<blockquote[^>]*>([\s\S]*?)<\/blockquote>/i',
            static function (array $matches): string {
                $inner = trim(strip_tags($matches[1], '<br><p>'));
                $inner = preg_replace('/<br\s*\/?>/i', "\n", $inner) ?? $inner;
                $inner = preg_replace('/<p[^>]*>([\s\S]*?)<\/p>/i', "$1\n", $inner) ?? $inner;
                $lines = explode("\n", trim(strip_tags($inner)));
                $quotedLines = array_map(static fn (string $line): string => '> ' . trim($line), $lines);
                return "\n\n" . implode("\n", $quotedLines) . "\n\n";
            },
            $content
        ) ?? $content;
    }

    private static function convertLists(string $content): string
    {
        $content = preg_replace_callback(
            '/<ul[^>]*>([\s\S]*?)<\/ul>/i',
            static function (array $matches): string {
                preg_match_all('/<li([^>]*)>([\s\S]*?)<\/li>/i', $matches[1], $liMatches);
                $items = [];
                foreach ($liMatches[2] as $idx => $li) {
                    $attrs = $liMatches[1][$idx] ?? '';
                    $isTask = str_contains($attrs, 'taskItem') || str_contains($li, 'type="checkbox"');
                    $isChecked = str_contains($attrs, 'data-checked="true"') || str_contains($li, 'checked');
                    $itemText = trim(strip_tags($li));
                    if ($itemText !== '') {
                        $prefix = $isTask ? ($isChecked ? '- [x] ' : '- [ ] ') : '- ';
                        $items[] = $prefix . $itemText;
                    }
                }
                return "\n\n" . implode("\n", $items) . "\n\n";
            },
            $content
        ) ?? $content;

        $content = preg_replace_callback(
            '/<ol[^>]*>([\s\S]*?)<\/ol>/i',
            static function (array $matches): string {
                preg_match_all('/<li[^>]*>([\s\S]*?)<\/li>/i', $matches[1], $liMatches);
                $items = [];
                $index = 1;
                foreach ($liMatches[1] as $li) {
                    $itemText = trim(strip_tags($li));
                    if ($itemText !== '') {
                        $items[] = "{$index}. " . $itemText;
                        $index++;
                    }
                }
                return "\n\n" . implode("\n", $items) . "\n\n";
            },
            $content
        ) ?? $content;

        return $content;
    }

    private static function convertTables(string $content): string
    {
        return preg_replace_callback(
            '/<table[^>]*>([\s\S]*?)<\/table>/i',
            static function (array $matches): string {
                $tableHtml = $matches[1];
                preg_match_all('/<tr[^>]*>([\s\S]*?)<\/tr>/i', $tableHtml, $trMatches);
                if (empty($trMatches[1])) {
                    return '';
                }

                $rows = [];
                $colCount = 0;
                foreach ($trMatches[1] as $tr) {
                    preg_match_all('/<(?:th|td)[^>]*>([\s\S]*?)<\/(?:th|td)>/i', $tr, $cellMatches);
                    $cells = array_map(static fn (string $c): string => trim(strip_tags($c)), $cellMatches[1] ?? []);
                    if ($cells !== []) {
                        $rows[] = $cells;
                        if (count($cells) > $colCount) {
                            $colCount = count($cells);
                        }
                    }
                }

                if ($rows === [] || $colCount === 0) {
                    return '';
                }

                $output = "\n\n";
                $header = $rows[0];
                while (count($header) < $colCount) {
                    $header[] = '';
                }
                $output .= '| ' . implode(' | ', $header) . " |\n";
                $output .= '| ' . implode(' | ', array_fill(0, $colCount, '---')) . " |\n";

                for ($r = 1; $r < count($rows); $r++) {
                    $row = $rows[$r];
                    while (count($row) < $colCount) {
                        $row[] = '';
                    }
                    $output .= '| ' . implode(' | ', $row) . " |\n";
                }

                return $output . "\n";
            },
            $content
        ) ?? $content;
    }

    private static function convertSpoilers(string $content): string
    {
        $content = preg_replace_callback(
            '/<details[^>]*>\s*<summary[^>]*>([\s\S]*?)<\/summary>([\s\S]*?)<\/details>/i',
            static function (array $matches): string {
                $title = trim(strip_tags($matches[1]));
                $inner = trim(strip_tags($matches[2]));
                if ($title !== '' && strtolower($title) !== 'spoiler') {
                    return "\n\n[spoiler title=\"{$title}\"]\n{$inner}\n[/spoiler]\n\n";
                }
                return "\n\n[spoiler]\n{$inner}\n[/spoiler]\n\n";
            },
            $content
        ) ?? $content;

        return $content;
    }
}
