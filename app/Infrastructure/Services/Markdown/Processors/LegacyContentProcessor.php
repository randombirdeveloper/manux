<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Markdown\Processors;

use App\Application\DTOs\RichContentContext;
use App\Security\XssFilter;

final class LegacyContentProcessor
{
    public function processQuotes(string $content): string
    {
        $iterations = 0;
        while ($iterations < 5 && preg_match('/\[quote(?:\s+([^\]]+)|(?:=|&#61;)([^\]]+))?\]([\s\S]*?)\[\/quote\]/i', $content)) {
            $content = (string)preg_replace_callback(
                '/\[quote(?:\s+([^\]]+)|(?:=|&#61;)([^\]]+))?\]([\s\S]*?)\[\/quote\]/i',
                function (array $matches): string {
                    $rawAttr = trim(($matches[1] ?? '') !== '' ? $matches[1] : ($matches[2] ?? ''));
                    $decodedAttr = html_entity_decode($rawAttr, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $author = trim($decodedAttr, " \t\n\r\0\x0B\"'");
                    $body = trim($matches[3]);
                    $authorHtml = $author !== ''
                        ? '<div class="post-quote__author font-semibold text-xs text-primary mb-1"><i class="fa-solid fa-quote-left mr-1.5 opacity-60"></i>' . XssFilter::escape($author) . ':</div>'
                        : '';
                    return '<blockquote class="post-quote my-3 p-3.5 rounded-xl border-l-4 border-l-primary bg-surface-elevated/60 border border-white/5">'
                        . $authorHtml
                        . '<div class="post-quote__body text-xs text-muted leading-relaxed">' . $body . '</div>'
                        . '</blockquote>';
                },
                $content
            );
            $iterations++;
        }

        return $content;
    }

    public function processMentions(string $content, ?RichContentContext $context = null): string
    {
        if ($context !== null && !$context->allowMentions) {
            return $content;
        }

        $codePlaceholders = [];
        $content = (string)preg_replace_callback('/<pre\b[^>]*>[\s\S]*?<\/pre>/i', function (array $matches) use (&$codePlaceholders): string {
            $key = '##MENTION_PRE_' . count($codePlaceholders) . '##';
            $codePlaceholders[$key] = $matches[0];
            return $key;
        }, $content);

        $content = (string)preg_replace_callback('/<code\b[^>]*>[\s\S]*?<\/code>/i', function (array $matches) use (&$codePlaceholders): string {
            $key = '##MENTION_CODE_' . count($codePlaceholders) . '##';
            $codePlaceholders[$key] = $matches[0];
            return $key;
        }, $content);

        $content = (string)preg_replace_callback(
            '/(^|[\s>(])@([a-zA-Z0-9_-]{2,32})\b/u',
            function (array $matches): string {
                $prefix = $matches[1];
                $username = $matches[2];
                $safeUser = XssFilter::escape($username);
                $profileUrl = '/u/' . urlencode($safeUser);
                if (function_exists('route')) {
                    try {
                        $profileUrl = route('users.profile', ['username' => $safeUser]);
                    } catch (\Throwable) {
                        $profileUrl = '/u/' . urlencode($safeUser);
                    }
                }
                return $prefix . '<a href="' . $profileUrl . '" class="mention-tag inline-flex items-center gap-1 font-semibold text-primary bg-primary/10 hover:bg-primary/20 px-1.5 py-0.5 rounded transition-colors" data-mention="' . $safeUser . '">@' . $safeUser . '</a>';
            },
            $content
        );

        foreach ($codePlaceholders as $key => $rawCode) {
            $content = str_replace($key, $rawCode, $content);
        }

        return $content;
    }

    public function isLikelyHtml(string $content): bool
    {
        if (preg_match('/<\/?(p|div|span|h[1-6]|ul|ol|li|table|tr|td|th|blockquote|pre|code|strong|em|u|del|img|a|details|summary)\b/i', $content) === 1) {
            return true;
        }

        return false;
    }

    public function processAlignments(string $content): string
    {
        $content = (string)preg_replace('/\[center\]([\s\S]*?)\[\/center\]/i', '<div class="text-center" style="text-align: center;">$1</div>', $content);
        $content = (string)preg_replace('/\[right\]([\s\S]*?)\[\/right\]/i', '<div class="text-right" style="text-align: right;">$1</div>', $content);
        $content = (string)preg_replace('/\[justify\]([\s\S]*?)\[\/justify\]/i', '<div class="text-justify" style="text-align: justify;">$1</div>', $content);
        return (string)preg_replace_callback(
            '/\[align=(left|center|right|justify)\]([\s\S]*?)\[\/align\]/i',
            function (array $m): string {
                $dir = strtolower($m[1]);
                return '<div class="text-' . $dir . '" style="text-align: ' . $dir . ';">' . $m[2] . '</div>';
            },
            $content
        );
    }
}
