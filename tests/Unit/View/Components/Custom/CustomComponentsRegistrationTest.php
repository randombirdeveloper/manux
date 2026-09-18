<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components\Custom;

use App\View\Components\ComponentRegistry;
use App\View\PageBuilder\PageBuilderEngine;
use PHPUnit\Framework\TestCase;

class CustomComponentsRegistrationTest extends TestCase
{
    public function testAllTenCustomComponentsAreRegistered(): void
    {
        $registry = new ComponentRegistry();
        $engine = new PageBuilderEngine($registry);

        $expected = [
            'custom-card',
            'custom-accordion',
            'custom-text',
            'custom-image',
            'custom-button',
            'custom-link',
            'custom-alert',
            'custom-spacer',
            'custom-divider',
            'custom-video',
        ];

        foreach ($expected as $compName) {
            self::assertNotNull($registry->get($compName), "Component {$compName} should be registered");
        }
    }

    public function testCatalogIncludesCustomComponentsMetadata(): void
    {
        $registry = new ComponentRegistry();
        new PageBuilderEngine($registry);

        $catalog = $registry->getCatalog();
        $catalogNames = array_column($catalog, 'name');

        $expected = [
            'custom-card',
            'custom-accordion',
            'custom-text',
            'custom-image',
            'custom-button',
            'custom-link',
            'custom-alert',
            'custom-spacer',
            'custom-divider',
            'custom-video',
        ];

        foreach ($expected as $compName) {
            self::assertContains($compName, $catalogNames);
            $found = null;
            foreach ($catalog as $item) {
                if ($item['name'] === $compName) {
                    $found = $item;
                    break;
                }
            }
            self::assertNotNull($found);
            self::assertNotEmpty($found['editable_props']);
            self::assertIsArray($found['default_props']);
        }
    }

    public function testPageBuilderEngineRendersCustomWidgetMarkup(): void
    {
        $registry = new ComponentRegistry();
        $engine = new PageBuilderEngine($registry);

        $widget = [
            'id' => 'w_custom_alert_1',
            'component' => 'custom-alert',
            'props' => [
                'title' => 'Important Alert',
                'message' => 'Community update message',
                'variant' => 'warning',
            ],
        ];

        $html = $engine->renderWidget($widget);

        self::assertStringContainsString('builder-widget-wrapper', $html);
        self::assertStringContainsString('data-shell-widget=\'w_custom_alert_1\'', $html);
        self::assertStringContainsString('data-component=\'custom-alert\'', $html);
        self::assertStringContainsString('Important Alert', $html);
        self::assertStringContainsString('Community update message', $html);
    }
}
