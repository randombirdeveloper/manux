<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Markdown;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class RichContentSanitizer
{
    private ?HtmlSanitizer $sanitizer = null;
    private ?\App\Security\NativeDomHtmlSanitizer $nativeSanitizer = null;

    public function __construct()
    {
        if (!class_exists(HtmlSanitizer::class)) {
            $this->nativeSanitizer = new \App\Security\NativeDomHtmlSanitizer();
            return;
        }

        $config = (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowRelativeMedias()
            ->allowRelativeLinks()
            ->allowAttribute('class', '*')
            ->allowAttribute('id', '*')
            ->allowAttribute('role', '*')
            ->allowAttribute('tabindex', '*')
            ->allowAttribute('title', '*')
            ->allowAttribute('data-spoiler', '*')
            ->allowAttribute('data-action', '*')
            ->allowAttribute('data-embed-provider', '*')
            ->allowAttribute('data-embed-id', '*')
            ->allowAttribute('data-embed-src', '*')
            ->allowAttribute('data-embed-kind', '*')
            ->allowAttribute('data-mention', '*')
            ->allowAttribute('aria-expanded', '*')
            ->allowAttribute('aria-label', '*')
            ->allowAttribute('aria-hidden', '*')
            ->allowAttribute('align', '*')
            ->allowElement('details', ['class', 'data-spoiler'])
            ->allowElement('summary', ['class'])
            ->allowElement('u', ['class'])
            ->allowElement('del', ['class'])
            ->allowElement('s', ['class'])
            ->allowElement('span', ['class', 'id', 'role', 'tabindex', 'title', 'aria-expanded', 'aria-label', 'aria-hidden', 'data-spoiler', 'data-mention', 'data-action'])
            ->allowElement('div', ['class', 'id', 'role', 'data-embed-provider', 'data-embed-id', 'data-embed-src', 'data-embed-kind', 'data-action'])
            ->allowElement('blockquote', ['class'])
            ->allowElement('pre', ['class'])
            ->allowElement('code', ['class'])
            ->allowElement('table', ['class'])
            ->allowElement('thead', ['class'])
            ->allowElement('tbody', ['class'])
            ->allowElement('tr', ['class'])
            ->allowElement('th', ['align', 'class'])
            ->allowElement('td', ['align', 'class'])
            ->allowElement('img', ['src', 'alt', 'title', 'class', 'loading'])
            ->allowElement('a', ['href', 'target', 'rel', 'class', 'data-mention', 'title'])
            ->allowElement('button', ['type', 'class', 'id', 'aria-label', 'data-action'])
            ->allowElement('input', ['type', 'checked', 'disabled', 'class', 'id'])
            ->allowElement('i', ['class', 'aria-hidden']);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $cleaned = $this->sanitizer !== null
            ? $this->sanitizer->sanitize($html)
            : ($this->nativeSanitizer ?? new \App\Security\NativeDomHtmlSanitizer())->sanitize($html);
        $cleaned = (string)preg_replace('/on[a-z]+(?:\s*=\s*|\s*&#61;\s*)(?:"[^"]*"|\'[^\']*\'|&#34;[^&#]*&#34;|&#039;[^&#]*&#039;|[^\s>]+)/i', '', $cleaned);
        return str_replace('&#64;', '@', $cleaned);
    }
}
