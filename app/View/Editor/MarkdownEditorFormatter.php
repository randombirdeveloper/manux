<?php

declare(strict_types=1);

namespace App\View\Editor;

use App\Application\Contracts\RichContentRendererInterface;
use App\Application\DTOs\RichContentContext;
use App\Infrastructure\Services\Markdown\RichContentRenderer;

class MarkdownEditorFormatter implements RichEditorFormatterInterface
{
    private RichContentRendererInterface $renderer;

    public function __construct(?RichContentRendererInterface $renderer = null)
    {
        if ($renderer !== null) {
            $this->renderer = $renderer;
        } elseif (function_exists('app') && app()->has(RichContentRendererInterface::class)) {
            $this->renderer = app(RichContentRendererInterface::class);
        } else {
            $this->renderer = new RichContentRenderer();
        }
    }

    public function render(string $content, ?RichContentContext $context = null): string
    {
        if (trim($content) === '') {
            return '';
        }

        $ctx = $context ?? new RichContentContext(contentFormat: 'markdown_v1');
        return $this->renderer->render($content, $ctx);
    }

    public function renderBlog(string $content, ?RichContentContext $context = null): string
    {
        if (trim($content) === '') {
            return '';
        }

        $ctx = $context ?? new RichContentContext(contentFormat: 'blog');
        return $this->renderer->render($content, $ctx);
    }

    public function sanitize(string $html): string
    {
        return $this->renderer->sanitize($html);
    }
}
