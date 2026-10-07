<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Core\Features\FeatureDiscoverer;
use App\Core\Features\FeatureRegistry;
use App\Events\Hook;
use App\Plugins\Contracts\ContentBlockContributorInterface;
use App\Plugins\PluginDiscoverer;
use App\Plugins\PluginManager;
use App\Plugins\Registry\ContentBlockRegistry;
use App\Plugins\Registry\CronExpressionEvaluator;
use App\Plugins\Registry\ScheduledTaskRegistry;
use App\Plugins\SpoilerPlugin\Services\SpoilerParser;
use App\View\Editor\MarkdownEditorFormatter;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class AnimePluginsDiscoveryAndLifecycleTest extends TestCase
{
    private FeatureRegistry $featureRegistry;
    private ScheduledTaskRegistry $taskRegistry;
    private ContentBlockRegistry $blockRegistry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->featureRegistry = new FeatureRegistry();
        $this->taskRegistry = ScheduledTaskRegistry::getInstance();
        $this->taskRegistry->clear();
        $this->blockRegistry = ContentBlockRegistry::getInstance();
        $this->blockRegistry->clear();
        Hook::clearHooks();
    }

    protected function tearDown(): void
    {
        $this->taskRegistry->clear();
        $this->blockRegistry->clear();
        Hook::clearHooks();
        parent::tearDown();
    }

    public function testManifestDiscoveryFindsAllAnimeAndMangaPlugins(): void
    {
        $discoverer = new FeatureDiscoverer();
        $discoverer->discoverPlugins($this->featureRegistry);

        $expectedPluginIds = [
            'anilist',
            'kitsu',
            'episode-discussion',
            'versus',
            'tierlist',
            'minireview',
            'scene-finder',
            'media-discovery',
            'lore-archive',
            'my_anime_list',
            'spoiler',
            'profile_decoration',
            'media-library',
        ];

        foreach ($expectedPluginIds as $id) {
            self::assertTrue(
                $this->featureRegistry->hasManifest($id),
                "Expected plugin manifest '{$id}' to be discovered."
            );
        }
    }

    public function testCronExpressionEvaluatorMatchesDueTimes(): void
    {
        $tz = new DateTimeZone('UTC');

        $mondayNoon = new DateTimeImmutable('2026-09-21 12:00:00', $tz);
        self::assertTrue(CronExpressionEvaluator::isDue('* * * * *', $mondayNoon, $tz));
        self::assertTrue(CronExpressionEvaluator::isDue('0 12 * * 1', $mondayNoon, $tz));
        self::assertTrue(CronExpressionEvaluator::isDue('*/5 12 * * *', $mondayNoon, $tz));
        self::assertFalse(CronExpressionEvaluator::isDue('30 12 * * *', $mondayNoon, $tz));
        self::assertFalse(CronExpressionEvaluator::isDue('0 13 * * *', $mondayNoon, $tz));
        self::assertFalse(CronExpressionEvaluator::isDue('0 12 * * 2', $mondayNoon, $tz));

        $stepTime = new DateTimeImmutable('2026-09-21 12:15:00', $tz);
        self::assertTrue(CronExpressionEvaluator::isDue('*/15 * * * *', $stepTime, $tz));
        self::assertTrue(CronExpressionEvaluator::isDue('10,15,20 * * * *', $stepTime, $tz));
        self::assertFalse(CronExpressionEvaluator::isDue('*/10 * * * *', $stepTime, $tz));
    }

    public function testScheduledTaskRegistryExecutionAndLocking(): void
    {
        $counter = 0;
        $this->taskRegistry->registerTask('test_plugin', 'test_job', function () use (&$counter) {
            $counter++;
            return 'done';
        }, '* * * * *');

        $tz = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('2026-09-21 12:00:00', $tz);

        $results = $this->taskRegistry->runActiveTasks(null, null, false, $now, $tz);
        self::assertSame(1, $counter);
        self::assertArrayHasKey('test_plugin.test_job', $results);
        self::assertSame('success', $results['test_plugin.test_job']['status']);

        $logs = $this->taskRegistry->getRunLogs();
        self::assertArrayHasKey('test_plugin.test_job', $logs);
        self::assertSame(1, $logs['test_plugin.test_job']['run_count']);
        self::assertSame(1, $logs['test_plugin.test_job']['success_count']);
    }

    public function testContentBlockRegistryRendersPlaceholderWhenPluginUnavailable(): void
    {
        $input = 'Here is a block: [[block type="versus" id="999"]] in text.';
        $output = $this->blockRegistry->parseAndRender($input, 1);

        self::assertStringContainsString('content-block-placeholder', $output);
        self::assertStringContainsString('data-block-type="versus"', $output);
        self::assertStringContainsString('data-block-id="999"', $output);
    }

    public function testContentBlockRegistryIgnoresCodeBlocks(): void
    {
        $contributor = new class () implements ContentBlockContributorInterface {
            public function getContentBlockTypes(): array
            {
                return ['versus'];
            }
            public function renderContentBlock(string $type, array $attributes, string $content, ?int $userId = null): string
            {
                return '<div class="rendered-versus">Versus # ' . ($attributes['id'] ?? '') . '</div>';
            }
            public function renderContentBlockPlaceholder(string $type, array $attributes = []): string
            {
                return '<div class="placeholder-versus">Placeholder</div>';
            }
        };

        $this->blockRegistry->registerBlock('versus', $contributor, 'versus');

        $input = "Example code:\n<pre><code>[[block type=\"versus\" id=\"42\"]]</code></pre>\nAnd live:\n[[block type=\"versus\" id=\"42\"]]";
        $output = $this->blockRegistry->parseAndRender($input, 1);

        self::assertStringContainsString('<pre><code>[[block type="versus" id="42"]]</code></pre>', $output);
        self::assertStringContainsString('<div class="rendered-versus">Versus # 42</div>', $output);
    }

    public function testSpoilerHtmlIsNotEscapedInRenderPipeline(): void
    {
        $parser = new SpoilerParser();
        $formatter = new MarkdownEditorFormatter();

        $postContent = "**Important:**\n[spoiler title=\"Final Battle\"]Goku wins[/spoiler]";
        $renderedMarkdown = $formatter->render($postContent);
        $spoilerParsed = $parser->parse($renderedMarkdown);

        self::assertStringContainsString('<strong>Important:</strong>', $spoilerParsed);
        self::assertStringContainsString('<details class="spoiler-widget spoiler-widget--collapse"', $spoilerParsed);
        self::assertStringContainsString('Final Battle', $spoilerParsed);
        self::assertStringContainsString('Goku wins', $spoilerParsed);
        self::assertStringNotContainsString('&lt;details', $spoilerParsed);
        self::assertStringNotContainsString('&lt;/details&gt;', $spoilerParsed);
    }
}
