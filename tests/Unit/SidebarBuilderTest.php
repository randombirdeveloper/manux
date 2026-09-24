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
        $this->assertTrue(str_contains($html, 'sidebar-link--active'), 'Active route link must have active brand background class');
        $this->assertTrue(str_contains($html, 'sidebar-link__icon'), 'Sidebar icons must be wrapped in icon circles');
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
        $this->assertTrue(str_contains($html, "class='sidebar-subnav '"), 'Dropdown container must NOT have hidden class when child is active');
    }

    public function testSidebarSingleItemWrapsInnerDiv(): void
    {
        $config = SidebarConfig::create();
        $config->addSection('social_section', 'Social Section', [
            ['key' => 'social_media', 'route' => 'admin.dashboard', 'label' => 'Sosyal Medya', 'icon' => 'fa-share-nodes']
        ]);

        $builder = SidebarBuilder::create('social_media')->setConfig($config);
        $html = $builder->render();

        $this->assertTrue(str_contains($html, "<a href='http://localhost:8000/admin' class='sidebar-link sidebar-link--active'") || str_contains($html, "class='sidebar-link sidebar-link--active'"), 'Single link must render sidebar-link--active');
        $this->assertTrue(str_contains($html, "<div class='sidebar-link__inner'>"), 'Single link must wrap icon and text inside sidebar-link__inner');
    }

    public function testSidebarBuilderAvatarAndFallbackRendering(): void
    {
        $builderWithAvatar = SidebarBuilder::create('dashboard');
        $builderWithAvatar->setUserProfile('Admin Person', 'Super Admin', 'AP', 'http://localhost:8000/uploads/avatars/custom.jpg');
        $htmlAvatar = $builderWithAvatar->render();

        $this->assertTrue(str_contains($htmlAvatar, 'sidebar-user-avatar-img'), 'Sidebar must render avatar image when avatar URL is provided');
        $this->assertTrue(str_contains($htmlAvatar, 'http://localhost:8000/uploads/avatars/custom.jpg'), 'Sidebar must contain avatar URL');

        $builderNoAvatar = SidebarBuilder::create('dashboard');
        $builderNoAvatar->setUserProfile('Admin Person', 'Super Admin', 'AP', '');
        $htmlNoAvatar = $builderNoAvatar->render();

        $this->assertTrue(str_contains($htmlNoAvatar, 'sidebar-user-initials'), 'Sidebar must render initials fallback when avatar URL is empty');
        $this->assertTrue(str_contains($htmlNoAvatar, 'AP'), 'Sidebar must render initials text');
    }

    public function testSidebarBuilderSetUserProfileOptionalAvatarUrl(): void
    {
        $builder = SidebarBuilder::create('dashboard');
        $builder->setUserProfile('Test User', 'Moderator');
        $html = $builder->render();

        $this->assertTrue(str_contains($html, 'Test User'), 'Sidebar must render given name');
        $this->assertTrue(str_contains($html, 'Moderator'), 'Sidebar must render given role');
    }

    public function testSidebarBuilderAccessibleAttributes(): void
    {
        $config = SidebarConfig::create();
        $config->addSection('test_section', 'Test Section', [
            ['key' => 'test_item', 'route' => 'admin.dashboard', 'label' => 'Test Dashboard', 'icon' => 'fa-house']
        ]);

        $builder = SidebarBuilder::create('test_item')->setConfig($config);
        $html = $builder->render();

        $this->assertTrue(str_contains($html, "title='Test Dashboard'"), 'Sidebar item must have title attribute');
        $this->assertTrue(str_contains($html, "aria-label='Test Dashboard'"), 'Sidebar item must have aria-label attribute');
    }

    public function testSidebarSessionUsernameResolution(): void
    {
        $_SESSION['user'] = ['user_name' => 'SessionAdminUser'];
        unset($_SESSION['admin_username'], $_SESSION['user']['username']);

        $builder = SidebarBuilder::create('dashboard');
        $html = $builder->render();

        $this->assertTrue(str_contains($html, 'SessionAdminUser'), 'SidebarBuilder must resolve user_name session key');
        unset($_SESSION['user']);
    }
}
