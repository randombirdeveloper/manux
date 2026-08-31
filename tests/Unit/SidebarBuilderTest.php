<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Navigation\SidebarBuilder;
use App\Navigation\SidebarConfig;

class SidebarBuilderTest extends TestCase
{
    public function testSidebarConfigDefaultSections(): void
    {
        $config = new SidebarConfig();
        $sections = $config->getSections();

        $this->assertTrue(isset($sections['general']), 'SidebarConfig must contain general section');
        $this->assertTrue(isset($sections['content']), 'SidebarConfig must contain content section');
        $this->assertTrue(isset($sections['members']), 'SidebarConfig must contain members section');
        $this->assertTrue(isset($sections['appearance']), 'SidebarConfig must contain appearance section');
        $this->assertTrue(isset($sections['system']), 'SidebarConfig must contain system section');
    }

    public function testSidebarBuilderRendering(): void
    {
        $builder = SidebarBuilder::create('dashboard');
        $html = $builder->render();

        $this->assertTrue(str_contains($html, '<aside id=\'sidebar\''), 'SidebarBuilder must render aside element');
        $this->assertTrue(str_contains($html, 'bg-brand-600'), 'Active route link must have active brand background class');
        $this->assertTrue(str_contains($html, 'rounded-full'), 'Sidebar icons must be wrapped in rounded-full circles');
        $this->assertStringContainsString(__('admin.common.default_site_name'), $html);
    }

    public function testSidebarConfigCustomSectionAndItem(): void
    {
        $config = SidebarConfig::create();
        $config->addSection('custom', 'Custom Section', [
            ['key' => 'custom_item', 'route' => 'admin.dashboard', 'label' => 'Custom Item', 'icon' => 'fa-star']
        ]);

        $builder = SidebarBuilder::create('custom_item')->setConfig($config);
        $html = $builder->render();

        $this->assertTrue(str_contains($html, 'fa-star'), 'SidebarBuilder must render custom section item icon');
    }

    public function testSidebarCollapsibleChildItemsRendering(): void
    {
        $config = SidebarConfig::create();
        $builder = SidebarBuilder::create('categories')->setConfig($config);
        $html = $builder->render();

        $this->assertTrue(str_contains($html, "data-sidebar-dropdown='dropdown-categories_parent'"), 'Parent item must have data-sidebar-dropdown attribute');
        $this->assertTrue(str_contains($html, "id='dropdown-categories_parent'"), 'Dropdown container must have dropdown id');
        $this->assertTrue(str_contains($html, 'fa-chevron-down'), 'Parent item must render chevron icon');
        $this->assertTrue(str_contains($html, 'rotate-180'), 'Chevron must be rotated when child item is active');
        $this->assertTrue(str_contains($html, "class='pl-3.5 pt-2 pb-2 my-2 space-y-2 border-l-2 border-brand-600/40 ml-6 transition-all '"), 'Dropdown container must NOT have hidden class when child is active');
    }
}
