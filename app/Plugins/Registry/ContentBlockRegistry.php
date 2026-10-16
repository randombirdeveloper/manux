<?php

declare(strict_types=1);

namespace App\Plugins\Registry;

use App\Plugins\Contracts\ContentBlockContributorInterface;
use App\Security\XssFilter;
use Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface;

final class ContentBlockRegistry
{
    private static ?self $instance = null;
    private array $contributors = [];

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public function registerBlock(string $type, ContentBlockContributorInterface $contributor, string $pluginId): void
    {
        $this->contributors[strtolower($type)] = [
            'contributor' => $contributor,
            'plugin_id' => $pluginId,
        ];
    }

    public function collectFromPlugins(array $plugins): void
    {
        foreach ($plugins as $plugin) {
            if ($plugin instanceof ContentBlockContributorInterface) {
                $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : (method_exists($plugin, 'getName') ? $plugin->getName() : '');
                $types = $plugin->getContentBlockTypes();
                foreach ($types as $type) {
                    $this->registerBlock((string)$type, $plugin, $slug);
                }
            }
        }
    }

    public function parseAndRender(string $content, ?int $userId = null, array $context = []): string
    {
        if ($content === '' || !str_contains($content, '[[block')) {
            return $content;
        }

        $codePlaceholders = [];
        $content = (string)preg_replace_callback('/<pre\b[^>]*>[\s\S]*?<\/pre>/i', function (array $matches) use (&$codePlaceholders): string {
            $key = '##PROTECTED_PRE_' . count($codePlaceholders) . '##';
            $codePlaceholders[$key] = $matches[0];
            return $key;
        }, $content);

        $content = (string)preg_replace_callback('/<code\b[^>]*>[\s\S]*?<\/code>/i', function (array $matches) use (&$codePlaceholders): string {
            $key = '##PROTECTED_CODE_' . count($codePlaceholders) . '##';
            $codePlaceholders[$key] = $matches[0];
            return $key;
        }, $content);

        $content = (string)preg_replace_callback('/\[\[block\s+([^\]]+)\]\]/i', function (array $matches) use ($userId, $context): string {
            $attrString = $matches[1];
            $attributes = $this->parseAttributes($attrString);
            $type = strtolower($attributes['type'] ?? '');
            if ($type === '') {
                return $matches[0];
            }

            return $this->render($type, $attributes, '', $userId, $context);
        }, $content);

        foreach ($codePlaceholders as $key => $rawCode) {
            $content = str_replace($key, $rawCode, $content);
        }

        return $content;
    }

    public function render(string $type, array $attributes, string $content = '', ?int $userId = null, array $context = []): string
    {
        $normalizedType = strtolower($type);
        if (!isset($this->contributors[$normalizedType])) {
            return $this->renderDefaultPlaceholder($normalizedType, $attributes);
        }

        $entry = $this->contributors[$normalizedType];
        $pluginId = (string)$entry['plugin_id'];
        $contributor = $entry['contributor'];

        $availability = null;
        if (function_exists('app') && app()->hasBindingOrInstance(ExtensionFeatureAvailabilityInterface::class)) {
            $resolved = app(ExtensionFeatureAvailabilityInterface::class);
            $availability = $resolved instanceof ExtensionFeatureAvailabilityInterface ? $resolved : null;
        }
        if ($availability !== null && !$availability->isExtensionActive($pluginId)) {
            if ($contributor instanceof ContentBlockContributorInterface) {
                return $contributor->renderContentBlockPlaceholder($normalizedType, $attributes);
            }
            return $this->renderDefaultPlaceholder($normalizedType, $attributes);
        }

        if ($contributor instanceof ContentBlockContributorInterface) {
            return $contributor->renderContentBlock($normalizedType, $attributes, $content, $userId);
        }

        return $this->renderDefaultPlaceholder($normalizedType, $attributes);
    }

    public function renderDefaultPlaceholder(string $type, array $attributes = []): string
    {
        $safeType = XssFilter::escape($type);
        $safeId = isset($attributes['id']) ? ' data-block-id="' . XssFilter::escape((string)$attributes['id']) . '"' : '';
        $text = XssFilter::escape((string)__('plugins.common.block_unavailable'));
        return '<div class="content-block-placeholder card card--bordered p-4 my-3 text-center text-muted" data-block-type="' . $safeType . '"' . $safeId . '><i class="fa-solid fa-cube mr-2 opacity-50"></i><span class="content-block-placeholder__text">' . $text . ' (' . $safeType . ')</span></div>';
    }

    public function hasBlock(string $type): bool
    {
        return isset($this->contributors[strtolower($type)]);
    }

    public function clear(): void
    {
        $this->contributors = [];
    }

    private function parseAttributes(string $attrString): array
    {
        $attributes = [];
        if (preg_match_all('/([a-zA-Z0-9_-]+)=(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/', $attrString, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $key = strtolower($match[1]);
                $val = ($match[2] ?? '') !== '' ? $match[2] : (($match[3] ?? '') !== '' ? $match[3] : ($match[4] ?? ''));
                $attributes[$key] = $val;
            }
        }
        return $attributes;
    }
}
