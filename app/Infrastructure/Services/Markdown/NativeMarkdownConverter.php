<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Markdown;

final class NativeMarkdownConverter
{
    private bool $allowRawHtml;

    public function __construct(bool $allowRawHtml = false)
    {
        $this->allowRawHtml = $allowRawHtml;
    }

    public function convert(string $markdown): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($markdown));
        if ($text === '') {
            return '';
        }

        $codeBlocks = [];
        $text = (string)preg_replace_callback(
            '/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/',
            static function (array $m) use (&$codeBlocks): string {
                $idx = count($codeBlocks);
                $lang = trim($m[1]);
                $escapedCode = htmlspecialchars($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $classAttr = $lang !== '' ? ' class="language-' . htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') . '"' : '';
                $codeBlocks[$idx] = "<pre><code{$classAttr}>{$escapedCode}</code></pre>";
                return "\n\n@@CODE_BLOCK_{$idx}@@\n\n";
            },
            $text
        );

        if (!$this->allowRawHtml) {
            $text = htmlspecialchars($text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $blocks = preg_split('/\n{2,}/', trim($text)) ?: [];
        $htmlBlocks = [];

        foreach ($blocks as $block) {
            $trimmed = trim($block);
            if ($trimmed === '') {
                continue;
            }

            if (preg_match('/^@@CODE_BLOCK_(\d+)@@$/', $trimmed, $m) === 1) {
                $idx = (int)$m[1];
                $htmlBlocks[] = $codeBlocks[$idx] ?? '';
                continue;
            }

            if (preg_match('/^(#{1,6})\s+(.+)$/m', $trimmed) === 1 && !str_contains($trimmed, "\n")) {
                $htmlBlocks[] = (string)preg_replace_callback(
                    '/^(#{1,6})\s+(.+)$/',
                    fn (array $hm): string => '<h' . strlen($hm[1]) . '>' . $this->parseInline($hm[2]) . '</h' . strlen($hm[1]) . '>',
                    $trimmed
                );
                continue;
            }

            if (preg_match('/^(?:---|\*\*\*|___)$/', $trimmed) === 1) {
                $htmlBlocks[] = '<hr />';
                continue;
            }

            if ($this->isTableBlock($trimmed)) {
                $htmlBlocks[] = $this->renderTable($trimmed);
                continue;
            }

            if ($this->isBlockquote($trimmed)) {
                $lines = array_map(
                    static fn (string $l): string => (string)preg_replace('/^>\s?|^&gt;\s?/', '', $l),
                    explode("\n", $trimmed)
                );
                $htmlBlocks[] = '<blockquote><p>' . $this->parseInline(implode("\n", $lines)) . '</p></blockquote>';
                continue;
            }

            if ($this->isUnorderedList($trimmed)) {
                $htmlBlocks[] = $this->renderUnorderedList($trimmed);
                continue;
            }

            if ($this->isOrderedList($trimmed)) {
                $htmlBlocks[] = $this->renderOrderedList($trimmed);
                continue;
            }

            $htmlBlocks[] = '<p>' . $this->parseInline($trimmed) . '</p>';
        }

        return implode("\n", $htmlBlocks);
    }

    private function parseInline(string $text): string
    {
        $inlineCodes = [];
        $text = (string)preg_replace_callback(
            '/`([^`\n]+)`/',
            static function (array $m) use (&$inlineCodes): string {
                $idx = count($inlineCodes);
                $inlineCodes[$idx] = '<code>' . htmlspecialchars(htmlspecialchars_decode($m[1], ENT_NOQUOTES), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>';
                return "@@INLINE_CODE_{$idx}@@";
            },
            $text
        );

        $text = (string)preg_replace_callback(
            '/!\[([^\]]*)\]\(([^\)\s]+)\)/',
            static function (array $m): string {
                $alt = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $src = htmlspecialchars($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return "<img src=\"{$src}\" alt=\"{$alt}\" />";
            },
            $text
        );

        $text = (string)preg_replace_callback(
            '/\[([^\]]+)\]\(([^\)\s]+)\)/',
            static function (array $m): string {
                $label = $m[1];
                $href = htmlspecialchars($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return "<a href=\"{$href}\">{$label}</a>";
            },
            $text
        );

        $text = (string)preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
        $text = (string)preg_replace('/__([^_]+)__/', '<strong>$1</strong>', $text);
        $text = (string)preg_replace('/~~([^~]+)~~/', '<del>$1</del>', $text);
        $text = (string)preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $text);
        $text = str_replace("\n", "<br />\n", $text);

        foreach ($inlineCodes as $idx => $codeHtml) {
            $text = str_replace("@@INLINE_CODE_{$idx}@@", $codeHtml, $text);
        }

        return $text;
    }

    private function isBlockquote(string $block): bool
    {
        return str_starts_with($block, '>') || str_starts_with($block, '&gt;');
    }

    private function isUnorderedList(string $block): bool
    {
        return preg_match('/^[-*+]\s+/m', $block) === 1;
    }

    private function isOrderedList(string $block): bool
    {
        return preg_match('/^\d+\.\s+/m', $block) === 1;
    }

    private function renderUnorderedList(string $block): string
    {
        $items = [];
        foreach (explode("\n", $block) as $line) {
            $item = (string)preg_replace('/^[-*+]\s+/', '', trim($line));
            if (str_starts_with($item, '[x] ') || str_starts_with($item, '[X] ')) {
                $items[] = '<li><input checked="" disabled="" type="checkbox"> ' . $this->parseInline(substr($item, 4)) . '</li>';
            } elseif (str_starts_with($item, '[ ] ')) {
                $items[] = '<li><input disabled="" type="checkbox"> ' . $this->parseInline(substr($item, 4)) . '</li>';
            } else {
                $items[] = '<li>' . $this->parseInline($item) . '</li>';
            }
        }
        return '<ul>' . implode('', $items) . '</ul>';
    }

    private function renderOrderedList(string $block): string
    {
        $items = [];
        foreach (explode("\n", $block) as $line) {
            $item = (string)preg_replace('/^\d+\.\s+/', '', trim($line));
            $items[] = '<li>' . $this->parseInline($item) . '</li>';
        }
        return '<ol>' . implode('', $items) . '</ol>';
    }

    private function isTableBlock(string $block): bool
    {
        $lines = explode("\n", $block);
        return count($lines) >= 2 && str_contains($lines[0], '|') && preg_match('/^\|?[\s:-]+\|[\s|:-]*$/', trim($lines[1])) === 1;
    }

    private function renderTable(string $block): string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), static fn (string $l): bool => $l !== ''));
        $headers = array_map('trim', explode('|', trim($lines[0], '|')));
        $thead = '<thead><tr>' . implode('', array_map(fn (string $h): string => '<th>' . $this->parseInline($h) . '</th>', $headers)) . '</tr></thead>';

        $rowsHtml = [];
        for ($i = 2; $i < count($lines); $i++) {
            $cells = array_map('trim', explode('|', trim($lines[$i], '|')));
            $rowsHtml[] = '<tr>' . implode('', array_map(fn (string $c): string => '<td>' . $this->parseInline($c) . '</td>', $cells)) . '</tr>';
        }

        $tbody = $rowsHtml !== [] ? '<tbody>' . implode('', $rowsHtml) . '</tbody>' : '';
        return '<table>' . $thead . $tbody . '</table>';
    }
}
