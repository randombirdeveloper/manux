<?php

declare(strict_types=1);

namespace App\View\Editor;

use App\Security\XssFilter;

class MarkdownEditorFormatter implements RichEditorFormatterInterface
{
    public function render(string $content): string
    {
        if (trim($content) === '') {
            return '';
        }

        $placeholders = [];
        $content = $this->protectCodeBlocks($content, $placeholders);
        $content = $this->protectInlineCode($content, $placeholders);
        $content = $this->protectQuotes($content, $placeholders);

        $html = htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = $this->parseFormatting($html);
        $html = nl2br($html);
        $html = $this->restorePlaceholders($html, $placeholders);

        return $this->sanitize($html);
    }

    public function sanitize(string $html): string
    {
        return XssFilter::cleanHtml($html);
    }

    private function protectCodeBlocks(string $content, array &$placeholders): string
    {
        return (string)preg_replace_callback('/```(?:[a-zA-Z0-9_-]*)\r?\n([\s\S]*?)```/s', function (array $matches) use (&$placeholders): string {
            $key = '##CODEBLOCK_' . count($placeholders) . '##';
            $escaped = htmlspecialchars(trim($matches[1]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $placeholders[$key] = '<pre class="bg-dark-bg/80 p-4 rounded-xl border border-white/10 overflow-x-auto text-xs font-mono my-3"><code>' . $escaped . '</code></pre>';
            return $key;
        }, $content);
    }

    private function protectInlineCode(string $content, array &$placeholders): string
    {
        return (string)preg_replace_callback('/`([^`\r\n]+)`/', function (array $matches) use (&$placeholders): string {
            $key = '##INLINECODE_' . count($placeholders) . '##';
            $escaped = htmlspecialchars($matches[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $placeholders[$key] = '<code>' . $escaped . '</code>';
            return $key;
        }, $content);
    }

    private function protectQuotes(string $content, array &$placeholders): string
    {
        $iterations = 0;
        while ($iterations < 5 && preg_match('/\[quote(?:="([^"]*)")?\]([\s\S]*?)\[\/quote\]/i', $content)) {
            $content = (string)preg_replace_callback('/\[quote(?:="([^"]*)")?\]([\s\S]*?)\[\/quote\]/i', function (array $matches) use (&$placeholders): string {
                $author = trim($matches[1]) !== '' ? htmlspecialchars(trim($matches[1]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
                $body = trim($matches[2]);
                $bodyHtml = nl2br(htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
                $authorHtml = $author !== '' ? '<div class="post-quote__author font-semibold text-xs text-primary mb-1"><i class="fa-solid fa-quote-left mr-1.5 opacity-60"></i>' . $author . ':</div>' : '';
                $key = '##QUOTEBLOCK_' . count($placeholders) . '##';
                $placeholders[$key] = '<blockquote class="post-quote my-3 p-3.5 rounded-xl border-l-4 border-l-primary bg-dark-bg/60 border border-white/5">' . $authorHtml . '<div class="post-quote__body text-xs text-dark-muted leading-relaxed">' . $bodyHtml . '</div></blockquote>';
                return $key;
            }, $content);
            $iterations++;
        }
        return $content;
    }

    private function parseFormatting(string $html): string
    {
        $html = (string)preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $html);
        $html = (string)preg_replace('/\*([^\*]+)\*/s', '<em>$1</em>', $html);
        $html = (string)preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s\)\'"]+|\/[^\s\)\'"]*)\)/i', function (array $matches): string {
            $label = $matches[1];
            $url = htmlspecialchars($matches[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline">' . $label . '</a>';
        }, $html);
        return $html;
    }

    private function restorePlaceholders(string $html, array $placeholders): string
    {
        foreach ($placeholders as $key => $rendered) {
            $html = str_replace($key, $rendered, $html);
        }
        return $html;
    }
}
