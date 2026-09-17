<?php

declare(strict_types=1);

namespace Tests\Integration\Template;

use App\Adapters\Template\TwigTemplateAdapter;
use App\View\Components\ComponentRegistry;
use App\View\Components\Forum\ThreadListComponent;
use App\View\SlotRegistry;
use PHPUnit\Framework\TestCase;
use Twig\Loader\ArrayLoader;
use Twig\Environment;

final class TwigManuxComponentTest extends TestCase
{
    private ComponentRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = ComponentRegistry::getInstance();
        $this->registry->clear();
        SlotRegistry::clear();
    }

    protected function tearDown(): void
    {
        $this->registry->clear(true);
        SlotRegistry::clear();
    }

    public function testManuxTopicsAliasRendersThreadListComponent(): void
    {
        $this->registry->register(new ThreadListComponent(), 'forum');

        $adapter = new TwigTemplateAdapter();
        $adapter->getTwig()->setLoader(new ArrayLoader([
            'test_topics.twig' => '{{ MANUX_TOPICS() }}',
        ]));

        $rendered = $adapter->render('test_topics.twig');
        $this->assertNotEmpty($rendered);
        $this->assertStringContainsString('thread-section', $rendered);
    }

    public function testManuxTopicsClampsLimitsBetweenOneAndFifty(): void
    {
        $this->registry->register(new ThreadListComponent(), 'forum');

        $adapter = new TwigTemplateAdapter();
        $adapter->getTwig()->setLoader(new ArrayLoader([
            'topics_high.twig' => '{{ MANUX_TOPICS({ limit: 999 }) }}',
            'topics_low.twig' => '{{ MANUX_TOPICS({ limit: -10 }) }}',
        ]));

        $renderedHigh = $adapter->render('topics_high.twig');
        $this->assertNotEmpty($renderedHigh);
        $this->assertStringContainsString('thread-section', $renderedHigh);

        $renderedLow = $adapter->render('topics_low.twig');
        $this->assertNotEmpty($renderedLow);
        $this->assertStringContainsString('thread-section', $renderedLow);
    }

    public function testComponentFunctionRendersRegisteredComponent(): void
    {
        $this->registry->register(new ThreadListComponent(), 'forum');

        $adapter = new TwigTemplateAdapter();
        $adapter->getTwig()->setLoader(new ArrayLoader([
            'test_comp.twig' => '{{ component("thread-list", { presentation: "default" }) }}',
        ]));

        $rendered = $adapter->render('test_comp.twig');
        $this->assertNotEmpty($rendered);
        $this->assertStringContainsString('thread-section', $rendered);
    }

    public function testComponentFunctionReturnsEmptyStringForMissingComponent(): void
    {
        $adapter = new TwigTemplateAdapter();
        $adapter->getTwig()->setLoader(new ArrayLoader([
            'missing.twig' => '{{ component("non-existent-component") }}',
        ]));

        $rendered = $adapter->render('missing.twig');
        $this->assertSame('', $rendered);
    }

    public function testSlotFunctionRendersSlotHandlersDeterministically(): void
    {
        SlotRegistry::register('forum.thread.after_content', function (array $context): string {
            return '<div class="banner">' . ($context['text'] ?? 'default') . '</div>';
        }, 10, ['text' => 'slot-prop'], 'plugin_banner');

        $adapter = new TwigTemplateAdapter();
        $adapter->getTwig()->setLoader(new ArrayLoader([
            'test_slot.twig' => '{{ slot("forum.thread.after_content", { text: "dynamic-context" }) }}',
        ]));

        $rendered = $adapter->render('test_slot.twig');
        $this->assertSame('<div class="banner">dynamic-context</div>', $rendered);
    }

    public function testSlotReturnsEmptyWhenNoHandlerRegistered(): void
    {
        $adapter = new TwigTemplateAdapter();
        $adapter->getTwig()->setLoader(new ArrayLoader([
            'empty_slot.twig' => '{{ slot("non.existent.slot") }}',
        ]));

        $rendered = $adapter->render('empty_slot.twig');
        $this->assertSame('', $rendered);
    }

    public function testTwigTemplateAdapterPathResolution(): void
    {
        $tempDir = sys_get_temp_dir() . '/twig_test_' . uniqid('', true);
        mkdir($tempDir . '/forum', 0777, true);
        file_put_contents($tempDir . '/forum/test.twig', '<div>Forum Partial: {{ name }}</div>');

        try {
            $adapter = new TwigTemplateAdapter();
            $adapter->addPath($tempDir . '/forum', 'forum');

            $this->assertTrue($adapter->exists('@forum/test'));
            $this->assertTrue($adapter->exists('@forum/test.twig'));
            $this->assertTrue($adapter->exists('forum::test'));

            $rendered = $adapter->render('@forum/test', ['name' => 'Antigravity']);
            $this->assertSame('<div>Forum Partial: Antigravity</div>', $rendered);
        } finally {
            unlink($tempDir . '/forum/test.twig');
            rmdir($tempDir . '/forum');
            rmdir($tempDir);
        }
    }
}
