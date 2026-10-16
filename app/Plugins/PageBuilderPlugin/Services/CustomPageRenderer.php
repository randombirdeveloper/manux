<?php

declare(strict_types=1);

namespace App\Plugins\PageBuilderPlugin\Services;

use App\Plugins\PageBuilderPlugin\Entities\CustomPage;
use App\View\Components\ComponentRegistry;
use App\View\PageBuilder\PageBuilderEngine;

final class CustomPageRenderer
{
    private ComponentRegistry $registry;
    private PageBuilderEngine $builderEngine;

    public function __construct(?ComponentRegistry $registry = null, ?PageBuilderEngine $builderEngine = null)
    {
        $this->builderEngine = $builderEngine ?? new PageBuilderEngine($registry);
        $this->registry = $registry ?? $this->builderEngine->getRegistry();
    }

    public function renderPage(CustomPage $page): string
    {
        $decodedLayout = !empty($page->layout_data) ? json_decode($page->layout_data, true) : [];
        if (empty($decodedLayout) && !empty($page->content_json)) {
            $candidate = json_decode($page->content_json, true);
            if (is_array($candidate) && (!empty($candidate['sections']) || !empty($candidate['nodes']) || !empty($candidate['blocks']) || !empty($candidate['components']))) {
                $decodedLayout = $candidate;
            }
        }
        $layoutData = is_array($decodedLayout) ? $decodedLayout : [];

        $html = "<div class='custom-page-container max-w-5xl mx-auto space-y-8 py-6' data-page-slug='" . htmlspecialchars($page->slug, ENT_QUOTES, 'UTF-8') . "'>";

        if (!empty($layoutData['nodes']) && is_array($layoutData['nodes'])) {
            $sections = \App\Modules\Experience\Domain\Model\LayoutDocumentV3::convertNodesToSections($layoutData['nodes']);
            $layoutData['sections'] = $sections;
            $layoutData['schema_version'] = 2;
        }

        if (!empty($layoutData['sections']) || !empty($layoutData['components'])) {
            $html .= $this->builderEngine->renderPage($layoutData);
            $html .= "</div>";
            return $html;
        }

        $blocks = isset($layoutData['blocks']) && is_array($layoutData['blocks'])
            ? $layoutData['blocks']
            : (array_is_list($layoutData) ? $layoutData : []);

        if (empty($blocks)) {
            $content = !empty($page->content_json) ? json_decode($page->content_json, true) : null;

            $html .= "<div class='custom-page-header border-b border-dark-border/60 pb-4'>";
            $html .= "<h1 class='text-3xl font-black text-white m-0'>" . htmlspecialchars($page->title, ENT_QUOTES, 'UTF-8') . "</h1>";
            $html .= "</div>";
            $html .= "<div class='custom-page-body prose dark:prose-invert max-w-none text-sm text-dark-muted leading-relaxed space-y-4'>";

            if (is_array($content)) {
                foreach ($content as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    if (($item['visible'] ?? true) === false || ($item['enabled'] ?? true) === false) {
                        continue;
                    }
                    $itemType = (string)($item['type'] ?? 'text');
                    $itemContent = (string)($item['content'] ?? '');
                    if ($itemType === 'heading') {
                        $level = max(1, min(6, (int)($item['level'] ?? 2)));
                        $html .= "<h{$level} class='font-bold text-white my-3'>" . htmlspecialchars($itemContent, ENT_QUOTES, 'UTF-8') . "</h{$level}>";
                    } else {
                        $html .= "<p>" . nl2br(htmlspecialchars($itemContent, ENT_QUOTES, 'UTF-8')) . "</p>";
                    }
                }
            } else {
                $rawHtml = is_string($content) ? $content : (string)($page->content_json ?? '');
                $html .= nl2br(htmlspecialchars($rawHtml, ENT_QUOTES, 'UTF-8'));
            }

            $html .= "</div>";
        } else {
            foreach ($blocks as $block) {
                if (!is_array($block)) {
                    continue;
                }
                $props = is_array($block['props'] ?? null) ? $block['props'] : [];
                if (($block['visible'] ?? true) === false || ($block['enabled'] ?? true) === false || ($props['visible'] ?? true) === false || ($props['enabled'] ?? true) === false) {
                    continue;
                }
                $componentName = (string)($block['component'] ?? ($block['name'] ?? ($block['type'] ?? '')));
                $resolvedName = $this->registry->has($componentName)
                    ? $componentName
                    : ((str_contains($componentName, '-') && $this->registry->has(str_replace('-', '_', $componentName)))
                        ? str_replace('-', '_', $componentName)
                        : ((str_contains($componentName, '_') && $this->registry->has(str_replace('_', '-', $componentName)))
                            ? str_replace('_', '-', $componentName)
                            : $componentName));

                $rendered = $resolvedName !== '' ? $this->registry->render($resolvedName, $props) : '';
                if (trim($rendered) !== '') {
                    $safeComp = htmlspecialchars($componentName, ENT_QUOTES, 'UTF-8');
                    $html .= "<div class='page-builder-block' data-component='{$safeComp}'>{$rendered}</div>";
                } elseif (!empty($block['html'])) {
                    $html .= "<div class='page-builder-block text-white text-sm'>" . (string)$block['html'] . "</div>";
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
