<?php

declare(strict_types=1);

namespace Tests\Unit\ExtensionPlatform;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionType;
use Framework\Contracts\Extension\ManifestContributions;
use Framework\Engine\ClassExtensionChainResolver;
use Framework\Engine\Compiler\TemplateModificationCompiler;
use Framework\Engine\ContributionAggregator;
use Framework\Engine\DeclarativeSettingsRenderer;
use Framework\Engine\ExtensionSafeModeManager;
use Framework\Engine\Installer\SlotInstaller;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class XenForoPhaseThreeExtensionPlatformTest extends TestCase
{
    public function testMultipleExtensionsCanContributeToSameSlotWithPriorityOrder(): void
    {
        $aggregator = new ContributionAggregator();

        $manifestA = new ExtensionManifest(
            id: 'plugin_alpha',
            name: 'Alpha Plugin',
            type: ExtensionType::PLUGIN,
            contributions: new ManifestContributions(slots: [
                'sidebar_top' => ['content' => '<div>Alpha Widget</div>', 'priority' => 20],
            ])
        );
        $manifestB = new ExtensionManifest(
            id: 'plugin_beta',
            name: 'Beta Plugin',
            type: ExtensionType::PLUGIN,
            contributions: new ManifestContributions(slots: [
                'sidebar_top' => ['content' => '<div>Beta Widget</div>', 'priority' => 5],
            ])
        );

        $aggregator->collectManifest($manifestA);
        $aggregator->collectManifest($manifestB);

        $slotInstaller = new SlotInstaller();
        foreach ($aggregator->getSlots() as $extId => $slots) {
            $slotInstaller->install($extId, $slots);
        }

        $ordered = $slotInstaller->getContributionsForSlot('sidebar_top');
        $this->assertCount(2, $ordered);
        $this->assertSame('plugin_beta', $ordered[0]['extension_id']);
        $this->assertSame('plugin_alpha', $ordered[1]['extension_id']);
    }

    public function testTemplateModificationCompilerAppliesRulesInPriorityOrder(): void
    {
        $compiler = new TemplateModificationCompiler();

        $compiler->register(
            'seo_plugin',
            'add_badge_after_title',
            'forum/thread/show',
            TemplateModificationCompiler::ACTION_INSERT_AFTER,
            '<h1>{{title}}</h1>',
            '<span class="verified-badge">SEO</span>',
            20
        );

        $compiler->register(
            'prefix_plugin',
            'prepend_prefix_before_title',
            'forum/thread/show',
            TemplateModificationCompiler::ACTION_INSERT_BEFORE,
            '<h1>{{title}}</h1>',
            '<span class="prefix">[Pinned]</span>',
            5
        );

        $source = '<header><h1>{{title}}</h1></header>';
        $compiled = $compiler->apply('forum/thread/show', $source);

        $this->assertSame(
            '<header><span class="prefix">[Pinned]</span><h1>{{title}}</h1><span class="verified-badge">SEO</span></header>',
            $compiled
        );

        $report = $compiler->getExecutionReport('forum/thread/show');
        $this->assertCount(2, $report);
        $this->assertTrue($report[0]['applied']);
        $this->assertSame('prefix_plugin', $report[0]['extension_id']);
        $this->assertTrue($report[1]['applied']);
        $this->assertSame('seo_plugin', $report[1]['extension_id']);
    }

    public function testDeclarativeSettingsRendererValidatesAndRendersHtml(): void
    {
        $renderer = new DeclarativeSettingsRenderer();
        $schema = [
            'enable_widget' => [
                'type' => 'boolean',
                'label' => 'Enable Sidebar Widget',
                'default' => false,
            ],
            'max_items' => [
                'type' => 'number',
                'label' => 'Max Items',
                'default' => 5,
                'min' => 1,
                'max' => 50,
            ],
            'display_mode' => [
                'type' => 'select',
                'label' => 'Display Mode',
                'default' => 'compact',
                'options' => ['compact' => 'Compact', 'cards' => 'Rich Cards'],
            ],
        ];

        $normalized = $renderer->normalizeValues($schema, [
            'enable_widget' => 'true',
            'max_items' => '15',
            'display_mode' => 'cards',
        ]);

        $this->assertTrue($normalized['enable_widget']);
        $this->assertSame(15, $normalized['max_items']);
        $this->assertSame('cards', $normalized['display_mode']);

        $html = $renderer->renderFormFieldsHtml('featured_threads', $schema, $normalized);
        $this->assertStringContainsString('data-setting-key=\'featured_threads.enable_widget\'', $html);
        $this->assertStringContainsString('data-setting-key=\'featured_threads.max_items\'', $html);
        $this->assertStringContainsString('value=\'cards\' selected', $html);

        $this->expectException(InvalidArgumentException::class);
        $renderer->normalizeValues($schema, ['max_items' => '500']);
    }

    public function testClassExtensionChainResolverWrapsDecoratorsInPriorityOrder(): void
    {
        $resolver = new ClassExtensionChainResolver();

        $baseObj = (object)['trace' => ['core']];

        $resolver->extend(
            'App\\Service\\PostFormatter',
            static function (object $inner): object {
                $inner->trace[] = 'plugin_b_prio_20';
                return $inner;
            },
            20,
            'plugin_b'
        );

        $resolver->extend(
            'App\\Service\\PostFormatter',
            static function (object $inner): object {
                $inner->trace[] = 'plugin_a_prio_5';
                return $inner;
            },
            5,
            'plugin_a'
        );

        $resolved = $resolver->resolve('App\\Service\\PostFormatter', $baseObj);
        $this->assertSame(['core', 'plugin_a_prio_5', 'plugin_b_prio_20'], $resolved->trace);
    }

    public function testExtensionSafeModeManagerBypassesPluginsAndFaultedExtensions(): void
    {
        $forumModule = new ExtensionManifest(id: 'forum', name: 'Forum', type: ExtensionType::MODULE);
        $goodPlugin = new ExtensionManifest(id: 'good_plugin', name: 'Good Plugin', type: ExtensionType::PLUGIN);
        $badPlugin = new ExtensionManifest(id: 'bad_plugin', name: 'Bad Plugin', type: ExtensionType::PLUGIN);

        $safeMode = new ExtensionSafeModeManager(false);
        $safeMode->recordExtensionFault('bad_plugin', new RuntimeException('Fatal boot failure'));

        $normalFiltered = $safeMode->filterManifests([
            'forum' => $forumModule,
            'good_plugin' => $goodPlugin,
            'bad_plugin' => $badPlugin,
        ]);
        $this->assertArrayHasKey('forum', $normalFiltered);
        $this->assertArrayHasKey('good_plugin', $normalFiltered);
        $this->assertArrayNotHasKey('bad_plugin', $normalFiltered);

        $safeMode->setSafeMode(true);
        $emergencyFiltered = $safeMode->filterManifests([
            'forum' => $forumModule,
            'good_plugin' => $goodPlugin,
            'bad_plugin' => $badPlugin,
        ]);
        $this->assertArrayHasKey('forum', $emergencyFiltered);
        $this->assertArrayNotHasKey('good_plugin', $emergencyFiltered);
        $this->assertArrayNotHasKey('bad_plugin', $emergencyFiltered);
    }
}
