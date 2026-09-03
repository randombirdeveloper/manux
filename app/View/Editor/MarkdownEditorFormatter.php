<?php

declare(strict_types=1);

namespace App\View\Editor;

use App\Security\XssFilter;

class MarkdownEditorFormatter implements RichEditorFormatterInterface
{
    public function render(string $content): string
    {
        $html = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
        $html = (string)preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $html);
        $html = (string)preg_replace('/\*([^\*]+)\*/s', '<em>$1</em>', $html);
        $html = (string)preg_replace('/`([^`]+)`/s', '<code>$1</code>', $html);
        $html = nl2br($html);

        return $this->sanitize($html);
    }

    public function sanitize(string $html): string
    {
        return XssFilter::cleanHtml($html);
    }
}
