<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Navigation\SidebarBuilder;
use App\Navigation\SidebarConfig;

class SidebarBuilderTest
{
    public function testSidebarConfigDefaultSections(): void
    {
        $config = new SidebarConfig();
        $sections = $config->getSections();

        assert(isset($sections['general']), 'SidebarConfig must contain general section');
        assert(isset($sections['content']), 'SidebarConfig must contain content section');
        assert(isset($sections['members']), 'SidebarConfig must contain members section');
        assert(isset($sections['appearance']), 'SidebarConfig must contain appearance section');
        assert(isset($sections['system']), 'SidebarConfig must contain system section');
    }

    public function testSidebarBuilderRendering(): void
    {
        $builder = SidebarBuilder::create('dashboard');
        $html = $builder->render();

        assert(str_contains($html, '<aside id=\'sidebar\''), 'SidebarBuilder must render aside element');
        assert(str_contains($html, 'bg-brand-600'), 'Active route link must have active brand background class');
        assert(str_contains($html, 'rounded-full'), 'Sidebar icons must be wrapped in rounded-full circles');
        assert(str_contains($html, 'DarkPan'), 'Sidebar must render brand title');
    }

    public function testSidebarConfigCustomSectionAndItem(): void
    {
        $config = SidebarConfig::create();
        $config->addSection('custom', 'Custom Section', [
            ['key' => 'custom_item', 'route' => 'admin.dashboard', 'label' => 'Custom Item', 'icon' => 'fa-star']
        ]);

        $builder = SidebarBuilder::create('custom_item')->setConfig($config);
        $html = $builder->render();

        assert(str_contains($html, 'fa-star'), 'SidebarBuilder must render custom section item icon');
    }
}
