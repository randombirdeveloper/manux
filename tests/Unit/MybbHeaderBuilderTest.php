<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Navigation\MybbHeaderBuilder;
use App\Navigation\MybbHeaderConfig;

class MybbHeaderBuilderTest extends TestCase
{
    public function testMybbHeaderConfigDefaultTabs(): void
    {
        $config = new MybbHeaderConfig();
        $tabs = $config->getTabs();

        $this->assertTrue(isset($tabs['general']) || isset($tabs['dashboard']), 'MybbHeaderConfig must contain general tab');
        $this->assertTrue(isset($tabs['content']), 'MybbHeaderConfig must contain content tab');
        $this->assertTrue(isset($tabs['members']) || isset($tabs['users']), 'MybbHeaderConfig must contain members tab');
        $this->assertTrue(isset($tabs['system']) || isset($tabs['settings']), 'MybbHeaderConfig must contain system tab');
        $this->assertTrue(isset($tabs['appearance']), 'MybbHeaderConfig must contain appearance tab');
    }

    public function testMybbHeaderBuilderRendering(): void
    {
        $builder = MybbHeaderBuilder::create('dashboard');
        $html = $builder->render();

        $this->assertTrue(str_contains($html, 'id="mybb-header-nav"'), 'MybbHeaderBuilder must render mybb-header-nav container');
        $this->assertTrue(str_contains($html, __('admin.common.default_site_name')), 'MybbHeaderBuilder must render the translated brand title');
        $this->assertTrue(str_contains($html, 'bg-brand-600/15'), 'Active tab must render active brand background styling');
    }

    public function testMybbHeaderConfigCustomTabAndSubItem(): void
    {
        $config = MybbHeaderConfig::create();
        $config->addTab('custom_tab', [
            'label' => 'Custom Tab',
            'icon' => 'fa-star',
            'children' => [
                ['key' => 'custom_child', 'route' => 'admin.dashboard', 'label' => 'Custom Child', 'icon' => 'fa-bolt']
            ]
        ]);

        $builder = MybbHeaderBuilder::create('custom_child')->setConfig($config);
        $html = $builder->render();

        $this->assertTrue(str_contains($html, 'fa-star'), 'MybbHeaderBuilder must render custom tab icon');
        $this->assertTrue(str_contains($html, 'fa-bolt'), 'MybbHeaderBuilder must render custom child item icon');
    }
}
