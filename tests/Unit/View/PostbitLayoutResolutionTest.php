<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\View\Components\Forum\PostListComponent;
use App\View\Components\Forum\ThreadHeaderComponent;
use PHPUnit\Framework\TestCase;

final class PostbitLayoutResolutionTest extends TestCase
{
    public function testPostListComponentDefaultsToVertical(): void
    {
        $component = new PostListComponent();
        $this->assertSame('post-list', $component->getName());
        $this->assertSame(['postbit_orientation' => 'inherit'], $component->getDefaultProps());
    }

    public function testThreadHeaderComponentDefaults(): void
    {
        $component = new ThreadHeaderComponent();
        $this->assertSame('thread-header', $component->getName());
        $defaults = $component->getDefaultProps();
        $this->assertTrue($defaults['show_badges']);
        $this->assertTrue($defaults['show_actions']);
        $this->assertTrue($defaults['show_search']);
    }

    public function testPostListComponentRendersOrientationDataset(): void
    {
        $component = new PostListComponent();
        $html = $component->render(
            ['postbit_orientation' => 'vertical'],
            [
                'posts' => [],
                'thread' => (object)['id' => 1, 'title' => 'Test Thread'],
                'postbitOrientation' => 'vertical',
                'postbitConfig' => ['user_override_allowed' => true],
                'postbitPreferenceKey' => 'pref_key_1',
            ]
        );

        $this->assertStringContainsString("id='thread-posts-flow'", $html);
        $this->assertStringContainsString("data-orientation='vertical'", $html);
        $this->assertStringContainsString("data-user-override-allowed='true'", $html);
        $this->assertStringContainsString("data-preference-key='pref_key_1'", $html);
    }

    public function testPostListComponentEnforcesAdminLockInDataset(): void
    {
        $component = new PostListComponent();
        $html = $component->render(
            ['postbit_orientation' => 'inherit'],
            [
                'posts' => [],
                'thread' => (object)['id' => 1, 'title' => 'Test Thread'],
                'postbitOrientation' => 'vertical',
                'postbitConfig' => ['user_override_allowed' => false],
            ]
        );

        $this->assertStringContainsString("data-user-override-allowed='false'", $html);
    }

    public function testThreadHeaderComponentRendersLayoutSwitchButtonContract(): void
    {
        $component = new ThreadHeaderComponent();
        $html = $component->render(
            ['show_badges' => true, 'show_actions' => true, 'show_search' => false],
            [
                'thread' => (object)['id' => 10, 'title' => 'Sample Topic', 'user_id' => 1],
                'postbitOrientation' => 'vertical',
                'postbitConfig' => ['user_override_allowed' => true],
                'isThreadDetail' => true,
            ]
        );

        $this->assertStringContainsString("aria-controls='thread-posts-flow'", $html);
        $this->assertStringContainsString("data-postbit-mode='vertical'", $html);
        $this->assertStringContainsString("data-postbit-mode='horizontal'", $html);
    }

    public function testThreadHeaderComponentHidesSwitchWhenOverrideDisabled(): void
    {
        $component = new ThreadHeaderComponent();
        $html = $component->render(
            ['show_badges' => true, 'show_actions' => true, 'show_search' => false],
            [
                'thread' => (object)['id' => 10, 'title' => 'Sample Topic', 'user_id' => 1],
                'postbitOrientation' => 'vertical',
                'postbitConfig' => ['user_override_allowed' => false],
                'isThreadDetail' => true,
            ]
        );

        $this->assertStringNotContainsString('postbit-layout-switch', $html);
    }
}
