<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class Sanitizer
{
    private static ?self $instance = null;
    private ?HtmlSanitizer $htmlSanitizer = null;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function clean(mixed $value, string $context = 'text'): string
    {
        return self::getInstance()->sanitize($value, $context);
    }

    public function sanitize(mixed $value, string $context = 'text'): string
    {
        if ($value === null) {
            return '';
        }

        $str = is_scalar($value) ? (string)$value : '';

        return match ($context) {
            'rich_html', 'html' => $this->sanitizeRichHtml($str),
            'attr', 'attribute' => $this->sanitizeAttribute($str),
            'url' => $this->sanitizeUrl($str),
            'xml' => $this->sanitizeXml($str),
            'svg' => $this->sanitizeSvg($str),
            default => $this->sanitizeText($str),
        };
    }

    public function sanitizeSvg(string $svg): string
    {
        return SvgSanitizer::clean($svg);
    }

    public function sanitizeText(string $text): string
    {
        if ($text === '') {
            return '';
        }

        if (!preg_match('//u', $text)) {
            $text = (string)mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }

        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    public function sanitizeAttribute(string $attr): string
    {
        if ($attr === '') {
            return '';
        }

        if (!preg_match('//u', $attr)) {
            $attr = (string)mb_convert_encoding($attr, 'UTF-8', 'UTF-8');
        }

        return htmlspecialchars($attr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    public function sanitizeUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, '#') || str_starts_with($trimmed, '?')) {
            if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/\\')) {
                return '';
            }
            return htmlspecialchars($trimmed, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        }

        $scheme = parse_url($trimmed, PHP_URL_SCHEME);
        if (!is_string($scheme) || !in_array(strtolower($scheme), ['http', 'https', 'mailto'], true)) {
            return '';
        }

        $filtered = filter_var($trimmed, FILTER_SANITIZE_URL);
        if ($filtered === false || $filtered === '') {
            return '';
        }

        return htmlspecialchars($filtered, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    public function sanitizeXml(string $xml): string
    {
        if ($xml === '') {
            return '';
        }

        if (!preg_match('//u', $xml)) {
            $xml = (string)mb_convert_encoding($xml, 'UTF-8', 'UTF-8');
        }

        return htmlspecialchars($xml, ENT_XML1, 'UTF-8', false);
    }

    public function sanitizeRichHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        if (!preg_match('//u', $html)) {
            $html = (string)mb_convert_encoding($html, 'UTF-8', 'UTF-8');
        }

        if (!class_exists(HtmlSanitizer::class)) {
            return (new NativeDomHtmlSanitizer())->sanitize($html);
        }

        if ($this->htmlSanitizer === null) {
            $config = (new HtmlSanitizerConfig())
                ->allowSafeElements()
                ->allowElement('blockquote')
                ->allowElement('code')
                ->allowElement('pre')
                ->allowElement('table')
                ->allowElement('thead')
                ->allowElement('tbody')
                ->allowElement('tr')
                ->allowElement('th')
                ->allowElement('td')
                ->allowElement('img', ['src', 'alt', 'title', 'width', 'height', 'loading'])
                ->allowElement('a', ['href', 'title', 'target', 'rel'])
                ->allowElement('span', ['class', 'data-mention', 'data-user-id'])
                ->allowElement('div', ['class', 'data-quote'])
                ->allowRelativeLinks()
                ->allowRelativeMedias();

            $this->htmlSanitizer = new HtmlSanitizer($config);
        }

        return $this->htmlSanitizer->sanitize($html);
    }
}
