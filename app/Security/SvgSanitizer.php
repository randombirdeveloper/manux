<?php

declare(strict_types=1);

namespace App\Security;

use DOMDocument;
use DOMElement;
use DOMNode;

final class SvgSanitizer
{
    private const DISALLOWED_TAGS = [
        'script', 'iframe', 'object', 'embed', 'applet', 'meta', 'link',
        'foreignobject', 'template', 'style', 'xml', 'html', 'head', 'body',
    ];

    public static function clean(string $svgContent): string
    {
        $trimmed = trim($svgContent);
        if ($trimmed === '' || !str_contains(strtolower($trimmed), '<svg')) {
            return '';
        }

        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;

        $previousErrors = libxml_use_internal_errors(true);

        try {
            $loaded = $dom->loadXML($svgContent, LIBXML_NONET);
            if (!$loaded || !$dom->documentElement) {
                return '';
            }

            if (strtolower($dom->documentElement->tagName) !== 'svg') {
                return '';
            }

            self::sanitizeNode($dom->documentElement);

            return (string)$dom->saveXML($dom->documentElement);
        } catch (\Throwable) {
            return '';
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        if ($node instanceof DOMElement) {
            $tagName = strtolower($node->tagName);
            if (in_array($tagName, self::DISALLOWED_TAGS, true)) {
                $node->parentNode?->removeChild($node);
                return;
            }

            $attributesToRemove = [];
            foreach ($node->attributes as $attribute) {
                $attrName = strtolower($attribute->name);
                $attrValue = trim($attribute->value);

                if (str_starts_with($attrName, 'on')) {
                    $attributesToRemove[] = $attribute->name;
                    continue;
                }

                if (preg_match('/^(?:javascript|vbscript|data\s*:\s*text\/html)/i', $attrValue) === 1) {
                    $attributesToRemove[] = $attribute->name;
                }
            }

            foreach ($attributesToRemove as $attrName) {
                $node->removeAttribute($attrName);
            }
        }

        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            self::sanitizeNode($child);
        }
    }
}
