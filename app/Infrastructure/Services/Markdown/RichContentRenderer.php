<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Markdown;

use App\Application\Contracts\EmbedProviderRegistryInterface;
use App\Application\Contracts\RichContentRendererInterface;
use App\Application\DTOs\RichContentContext;
use App\Infrastructure\Services\Embed\EmbedProviderRegistry;
use App\Infrastructure\Services\Markdown\Processors\EmbedContentProcessor;
use App\Infrastructure\Services\Markdown\Processors\LegacyContentProcessor;
use App\Infrastructure\Services\Markdown\Processors\SpoilerContentProcessor;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Extension\TaskList\TaskListExtension;
use League\CommonMark\MarkdownConverter;

final class RichContentRenderer implements RichContentRendererInterface
{
    private MarkdownConverter|NativeMarkdownConverter $converter;
    private MarkdownConverter|NativeMarkdownConverter $htmlConverter;
    private EmbedContentProcessor $embedProcessor;
    private SpoilerContentProcessor $spoilerProcessor;
    private LegacyContentProcessor $legacyProcessor;
    private RichContentSanitizer $sanitizer;

    public function __construct(
        ?EmbedProviderRegistryInterface $embedRegistry = null,
        ?SpoilerContentProcessor $spoilerProcessor = null,
        ?LegacyContentProcessor $legacyProcessor = null,
        ?RichContentSanitizer $sanitizer = null
    ) {
        if (class_exists(MarkdownConverter::class) && class_exists(Environment::class)) {
            $config = [
                'html_input' => 'escape',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 15,
            ];

            $environment = new Environment($config);
            $environment->addExtension(new CommonMarkCoreExtension());
            $environment->addExtension(new TableExtension());
            $environment->addExtension(new TaskListExtension());
            $environment->addExtension(new StrikethroughExtension());
            $environment->addExtension(new AutolinkExtension());

            $this->converter = new MarkdownConverter($environment);

            $htmlConfig = [
                'html_input' => 'allow',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 15,
            ];

            $htmlEnvironment = new Environment($htmlConfig);
            $htmlEnvironment->addExtension(new CommonMarkCoreExtension());
            $htmlEnvironment->addExtension(new TableExtension());
            $htmlEnvironment->addExtension(new TaskListExtension());
            $htmlEnvironment->addExtension(new StrikethroughExtension());
            $htmlEnvironment->addExtension(new AutolinkExtension());

            $this->htmlConverter = new MarkdownConverter($htmlEnvironment);
        } else {
            $this->converter = new NativeMarkdownConverter(false);
            $this->htmlConverter = new NativeMarkdownConverter(true);
        }

        $registry = $embedRegistry ?? (function_exists('app') && app()->has(EmbedProviderRegistryInterface::class) ? app(EmbedProviderRegistryInterface::class) : new EmbedProviderRegistry());
        $this->embedProcessor = new EmbedContentProcessor($registry);
        $this->spoilerProcessor = $spoilerProcessor ?? new SpoilerContentProcessor();
        $this->legacyProcessor = $legacyProcessor ?? new LegacyContentProcessor();
        $this->sanitizer = $sanitizer ?? new RichContentSanitizer();
    }

    public function render(string $content, ?RichContentContext $context = null): string
    {
        $trimmed = trim($content);
        if ($trimmed === '') {
            return '';
        }

        $format = $context?->contentFormat ?? 'legacy_auto';
        if ($format === 'blog' || $format === 'html' || $format === 'rich_html') {
            return $this->renderBlog($trimmed, $context);
        }

        if ($format === 'markdown_v1') {
            return $this->renderMarkdownV1($trimmed, $context);
        }

        return $this->renderLegacyAuto($trimmed, $context);
    }

    public function renderPreview(string $content, ?RichContentContext $context = null): string
    {
        return $this->render($content, $context);
    }

    public function sanitize(string $html): string
    {
        return $this->sanitizer->sanitize($html);
    }

    public function stripFormatting(string $content): string
    {
        $stripped = (string)preg_replace('/\[\[embed\s+[^\]]+\]\]/i', '', $content);
        $stripped = (string)preg_replace('/\[spoiler(?:\s+[^\]]+)?\]([\s\S]*?)\[\/spoiler\]/i', '$1', $stripped);
        $stripped = (string)preg_replace('/\[quote(?:\s+[^\]]+)?\]([\s\S]*?)\[\/quote\]/i', '$1', $stripped);
        $stripped = (string)preg_replace('/\[u\]([\s\S]*?)\[\/u\]/i', '$1', $stripped);
        $stripped = (string)preg_replace('/!\[([^\]]*)\]\([^\)]+\)/', '$1', $stripped);
        $stripped = (string)preg_replace('/\[([^\]]+)\]\([^\)]+\)/', '$1', $stripped);
        $stripped = (string)preg_replace('/^#+\s+/m', '', $stripped);
        $stripped = (string)preg_replace('/\[center\]([\s\S]*?)\[\/center\]/i', '$1', $stripped);
        $stripped = (string)preg_replace('/\[align=[^\]]+\]([\s\S]*?)\[\/align\]/i', '$1', $stripped);
        $stripped = (string)preg_replace('/[*_~`#]/', '', $stripped);
        $stripped = strip_tags($stripped);
        return trim((string)preg_replace('/\s+/', ' ', $stripped));
    }

    private function renderBlog(string $content, ?RichContentContext $context): string
    {
        $placeholders = [];
        $content = (string)preg_replace_callback(
            '/<(p|h[1-6]|div)\s+(?:style=[\'"]text-align:\s*(left|center|right|justify);?[\'"]|align=[\'"](left|center|right|justify)[\'"])>([\s\S]*?)<\/\1>/i',
            function (array $m) use (&$placeholders): string {
                $tag = strtolower($m[1]);
                $dir = strtolower($m[2] !== '' ? $m[2] : ($m[3] ?? 'left'));
                $inner = $m[4];
                $key = '##ALIGN_BLOCK_' . count($placeholders) . '##';
                $placeholders[$key] = "<{$tag} class=\"text-{$dir}\" align=\"{$dir}\">{$inner}</{$tag}>";
                return $key;
            },
            $content
        );

        $html = (string)$this->htmlConverter->convert($content);
        foreach ($placeholders as $key => $raw) {
            $html = str_replace(['<p>' . $key . '</p>', $key], $raw, $html);
        }
        $html = $this->legacyProcessor->processQuotes($html);
        $html = $this->legacyProcessor->processAlignments($html);
        $html = $this->embedProcessor->process($html, $context);
        $html = $this->spoilerProcessor->process($html, $context);
        $html = $this->legacyProcessor->processMentions($html, $context);
        $html = $this->enhanceHtmlElements($html);

        return $this->sanitizer->sanitize($html);
    }

    private function renderMarkdownV1(string $markdown, ?RichContentContext $context): string
    {
        $placeholders = [];
        $markdown = (string)preg_replace_callback(
            '/<(p|h[1-6]|div)\s+(?:style=[\'"]text-align:\s*(left|center|right|justify);?[\'"]|align=[\'"](left|center|right|justify)[\'"])>([\s\S]*?)<\/\1>/i',
            function (array $m) use (&$placeholders): string {
                $tag = strtolower($m[1]);
                $dir = strtolower($m[2] !== '' ? $m[2] : ($m[3] ?? 'left'));
                $inner = $m[4];
                $key = '##ALIGN_BLOCK_' . count($placeholders) . '##';
                $placeholders[$key] = "<{$tag} class=\"text-{$dir}\" style=\"text-align: {$dir};\">{$inner}</{$tag}>";
                return $key;
            },
            $markdown
        );

        $html = (string)$this->converter->convert($markdown);
        foreach ($placeholders as $key => $raw) {
            $html = str_replace(['<p>' . $key . '</p>', $key], $raw, $html);
        }
        $html = $this->legacyProcessor->processQuotes($html);
        $html = $this->legacyProcessor->processAlignments($html);
        $html = $this->embedProcessor->process($html, $context);
        $html = $this->spoilerProcessor->process($html, $context);
        $html = $this->legacyProcessor->processMentions($html, $context);
        $html = $this->enhanceHtmlElements($html);

        return $this->sanitizer->sanitize($html);
    }

    private function renderLegacyAuto(string $content, ?RichContentContext $context): string
    {
        if ($this->legacyProcessor->isLikelyHtml($content)) {
            $html = $this->legacyProcessor->processQuotes($content);
            $html = $this->legacyProcessor->processAlignments($html);
            $html = $this->embedProcessor->process($html, $context);
            $html = $this->spoilerProcessor->process($html, $context);
            $html = $this->legacyProcessor->processMentions($html, $context);
            $html = $this->enhanceHtmlElements($html);
            return $this->sanitizer->sanitize($html);
        }

        $placeholders = [];
        $content = (string)preg_replace_callback(
            '/<(p|h[1-6]|div)\s+(?:style=[\'"]text-align:\s*(left|center|right|justify);?[\'"]|align=[\'"](left|center|right|justify)[\'"])>([\s\S]*?)<\/\1>/i',
            function (array $m) use (&$placeholders): string {
                $tag = strtolower($m[1]);
                $dir = strtolower($m[2] !== '' ? $m[2] : ($m[3] ?? 'left'));
                $inner = $m[4];
                $key = '##ALIGN_BLOCK_' . count($placeholders) . '##';
                $placeholders[$key] = "<{$tag} class=\"text-{$dir}\" style=\"text-align: {$dir};\">{$inner}</{$tag}>";
                return $key;
            },
            $content
        );

        $html = (string)$this->converter->convert($content);
        foreach ($placeholders as $key => $raw) {
            $html = str_replace(['<p>' . $key . '</p>', $key], $raw, $html);
        }
        $html = $this->legacyProcessor->processQuotes($html);
        $html = $this->legacyProcessor->processAlignments($html);
        $html = $this->embedProcessor->process($html, $context);
        $html = $this->spoilerProcessor->process($html, $context);
        $html = $this->legacyProcessor->processMentions($html, $context);
        $html = $this->enhanceHtmlElements($html);

        return $this->sanitizer->sanitize($html);
    }

    private function enhanceHtmlElements(string $html): string
    {
        $html = (string)preg_replace('/<table>/i', '<table class="rich-table w-full text-left border-collapse my-4 rounded-xl overflow-hidden border border-white/10 text-sm">', $html);
        $html = (string)preg_replace('/<thead>/i', '<thead class="bg-surface-elevated text-xs uppercase font-semibold text-muted tracking-wider border-b border-white/10">', $html);
        $html = (string)preg_replace('/<th>/i', '<th scope="col" class="p-3 border border-white/5 font-semibold text-foreground">', $html);
        $html = (string)preg_replace('/<td>/i', '<td class="p-3 border border-white/5 text-muted">', $html);
        $html = (string)preg_replace('/<pre>/i', '<pre class="rich-pre bg-surface-elevated p-4 rounded-xl border border-white/10 overflow-x-auto text-xs font-mono my-3">', $html);
        $html = (string)preg_replace('/<img\s+(?!class)/i', '<img class="img-fluid rounded-xl max-w-full my-2 border border-white/5 shadow-md" loading="lazy" ', $html);
        $html = (string)preg_replace('/<blockquote(?! class="post-quote)/i', '<blockquote class="border-l-4 border-primary pl-4 py-1 my-3 bg-surface-elevated/40 italic text-muted">', $html);

        return $html;
    }
}
