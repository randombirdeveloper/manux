<?php

declare(strict_types=1);

namespace App\Plugins\PageBuilderPlugin\Services;

use App\Plugins\PageBuilderPlugin\Entities\CustomPage;
use App\View\Components\ComponentRegistry;

final class CustomPageRenderer
{
    private ComponentRegistry $registry;

    public function __construct(?ComponentRegistry $registry = null)
    {
        $this->registry = $registry ?? ComponentRegistry::getInstance();
    }

    public function renderPage(CustomPage $page): string
    {
        $layoutData = !empty($page->layout_data) ? json_decode($page->layout_data, true) : [];
        $blocks = is_array($layoutData) ? $layoutData : [];

        $html = "<div class='custom-page-container max-w-5xl mx-auto space-y-8 py-6' data-page-slug='" . htmlspecialchars($page->slug, ENT_QUOTES, 'UTF-8') . "'>";

        if (empty($blocks)) {
            $content = !empty($page->content_json) ? json_decode($page->content_json, true) : null;
            $rawHtml = is_string($content) ? $content : (string)($page->content_json ?? '');

            $html .= "<div class='custom-page-header border-b border-dark-border/60 pb-4'>";
            $html .= "<h1 class='text-3xl font-black text-white m-0'>" . htmlspecialchars($page->title, ENT_QUOTES, 'UTF-8') . "</h1>";
            $html .= "</div>";
            $html .= "<div class='custom-page-body prose dark:prose-invert max-w-none text-sm text-dark-muted leading-relaxed'>";
            $html .= nl2br(htmlspecialchars($rawHtml, ENT_QUOTES, 'UTF-8'));
            $html .= "</div>";
        } else {
            foreach ($blocks as $block) {
                $componentName = (string)($block['component'] ?? '');
                $props = is_array($block['props'] ?? null) ? $block['props'] : [];

                $component = $this->registry->get($componentName);
                if ($component !== null) {
                    $html .= "<div class='page-builder-block' data-component='{$componentName}'>";
                    $html .= $component->render($props);
                    $html .= "</div>";
                } elseif (!empty($block['html'])) {
                    $html .= "<div class='page-builder-block text-white text-sm'>";
                    $html .= (string)$block['html'];
                    $html .= "</div>";
                }
            }
        }

        $html .= "</div>";
        return $html;
    }

    public function render(CustomPage $page): string
    {
        return $this->renderPage($page);
    }
}
