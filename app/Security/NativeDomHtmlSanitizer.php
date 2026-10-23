<?php

declare(strict_types=1);

namespace App\Security;

use DOMDocument;
use DOMElement;
use DOMNode;

final class NativeDomHtmlSanitizer
{
    private const array DROP_ENTIRELY_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'applet',
        'form',
        'frameset',
        'frame',
        'base',
        'meta',
        'link',
        'svg',
        'math',
        'template',
        'noscript',
    ];

    private const array ALLOWED_TAGS = [
        'p' => ['class', 'align'],
        'br' => [],
        'hr' => ['class'],
        'b' => ['class'],
        'strong' => ['class'],
        'i' => ['class', 'aria-hidden'],
        'em' => ['class'],
        'u' => ['class'],
        's' => ['class'],
        'del' => ['class'],
        'sup' => ['class'],
        'sub' => ['class'],
        'blockquote' => ['class'],
        'pre' => ['class'],
        'code' => ['class'],
        'ul' => ['class'],
        'ol' => ['class', 'start'],
        'li' => ['class'],
        'dl' => ['class'],
        'dt' => ['class'],
        'dd' => ['class'],
        'h1' => ['class', 'id', 'align'],
        'h2' => ['class', 'id', 'align'],
        'h3' => ['class', 'id', 'align'],
        'h4' => ['class', 'id', 'align'],
        'h5' => ['class', 'id', 'align'],
        'h6' => ['class', 'id', 'align'],
        'table' => ['class'],
        'thead' => ['class'],
        'tbody' => ['class'],
        'tr' => ['class'],
        'th' => ['class', 'align', 'scope', 'colspan', 'rowspan'],
        'td' => ['class', 'align', 'colspan', 'rowspan'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading', 'class'],
        'a' => ['href', 'title', 'target', 'rel', 'class', 'data-mention'],
        'span' => ['class', 'id', 'role', 'tabindex', 'title', 'aria-expanded', 'aria-label', 'aria-hidden', 'data-spoiler', 'data-mention', 'data-user-id', 'data-action'],
        'div' => ['class', 'id', 'role', 'align', 'data-quote', 'data-embed-provider', 'data-embed-id', 'data-embed-src', 'data-embed-kind', 'data-action'],
        'details' => ['class', 'data-spoiler', 'open'],
        'summary' => ['class'],
        'button' => ['type', 'class', 'id', 'aria-label', 'data-action'],
        'input' => ['type', 'checked', 'disabled', 'class', 'id'],
    ];

    public function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        if (!preg_match('//u', $html)) {
            $html = (string)mb_convert_encoding($html, 'UTF-8', 'UTF-8');
        }

        if (!class_exists(DOMDocument::class)) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $previousState = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__sanitizer_root__">' . $html . '</div></body></html>';
        $loaded = @$dom->loadHTML($wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        if (!$loaded) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $root = $dom->getElementById('__sanitizer_root__');
        if (!$root instanceof DOMElement) {
            return '';
        }

        $this->cleanNodeChildren($root, $dom);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= (string)$dom->saveHTML($child);
        }

        return str_replace('&#64;', '@', $output);
    }

    private function cleanNodeChildren(DOMNode $parent, DOMDocument $dom): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_ENTIRELY_TAGS, true)) {
                $parent->removeChild($child);
                continue;
            }

            if (!isset(self::ALLOWED_TAGS[$tag])) {
                $this->cleanNodeChildren($child, $dom);
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);
                continue;
            }

            $this->sanitizeElementAttributes($child, $tag);
            $this->cleanNodeChildren($child, $dom);
        }
    }

    private function sanitizeElementAttributes(DOMElement $element, string $tag): void
    {
        $allowedAttrs = self::ALLOWED_TAGS[$tag] ?? [];
        $toRemove = [];

        if ($element->hasAttributes()) {
            foreach ($element->attributes as $attr) {
                $attrName = strtolower($attr->nodeName);
                $attrVal = trim((string)$attr->nodeValue);

                if (str_starts_with($attrName, 'on') || !in_array($attrName, $allowedAttrs, true)) {
                    $toRemove[] = $attr->nodeName;
                    continue;
                }

                if ($attrName === 'href' || $attrName === 'src' || $attrName === 'data-embed-src') {
                    if (!$this->isSafeUrl($attrVal, $attrName === 'src')) {
                        $toRemove[] = $attr->nodeName;
                    }
                }
            }
        }

        foreach ($toRemove as $attrName) {
            $element->removeAttribute($attrName);
        }

        if ($tag === 'input') {
            $type = strtolower($element->getAttribute('type'));
            if ($type !== 'checkbox') {
                $element->setAttribute('type', 'checkbox');
            }
            $element->setAttribute('disabled', 'disabled');
        }
    }

    private function isSafeUrl(string $url, bool $isMedia): bool
    {
        $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleaned = (string)preg_replace('/[\x00-\x20]+/', '', $decoded);
        if ($cleaned === '') {
            return false;
        }

        if (str_starts_with($cleaned, '/') || str_starts_with($cleaned, '#') || str_starts_with($cleaned, '?')) {
            return !str_starts_with($cleaned, '//') && !str_starts_with($cleaned, '/\\');
        }

        $scheme = strtolower((string)parse_url($cleaned, PHP_URL_SCHEME));
        $allowedSchemes = $isMedia ? ['http', 'https'] : ['http', 'https', 'mailto'];

        return in_array($scheme, $allowedSchemes, true);
    }
}
