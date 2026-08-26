<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\View\Components\FooterComponent;
use App\View\Components\NavbarComponent;
use App\View\Components\RichTextComponent;
use App\View\Components\SidebarComponent;
use App\View\Components\Forum\PollWidgetComponent;
use App\View\Components\Forum\SearchBoxComponent;
use App\View\Components\Forum\UserProfileCardComponent;
use App\View\PageBuilder\Templates\HeroSectionTemplate;
use App\View\PageBuilder\Templates\FeaturesGridTemplate;
use App\Navigation\Breadcrumb;

class ViewComponentsAndTemplatesTest extends TestCase
{
    public function testFooterComponent(): void
    {
        $comp = new FooterComponent();
        $this->assertEquals('footer', $comp->getName());
        $this->assertEquals('navigation', $comp->getCategory());
        $this->assertEquals('layout-footer', $comp->getIcon());
        $this->assertIsArray($comp->getDefaultProps());
        $this->assertIsArray($comp->getEditableProps());

        $html = $comp->render(['copyright' => 'My Forum']);
        $this->assertStringContainsString('My Forum', $html);
        $this->assertStringContainsString('<footer', $html);
    }

    public function testNavbarComponent(): void
    {
        $comp = new NavbarComponent();
        $this->assertEquals('navbar', $comp->getName());
        $this->assertEquals('navigation', $comp->getCategory());

        $html = $comp->render();
        $this->assertStringContainsString('<nav', $html);
    }

    public function testRichTextComponent(): void
    {
        $comp = new RichTextComponent();
        $this->assertEquals('rich-text', $comp->getName());
        $this->assertEquals('content', $comp->getCategory());

        $html = $comp->render(['content' => '<p>Hello Paragraph</p>']);
        $this->assertStringContainsString('Hello Paragraph', $html);
    }

    public function testSidebarComponent(): void
    {
        $comp = new SidebarComponent();
        $this->assertEquals('sidebar', $comp->getName());
        $this->assertEquals('layout', $comp->getCategory());

        $html = $comp->render();
        $this->assertStringContainsString('<aside', $html);
    }

    public function testPollWidgetComponent(): void
    {
        $comp = new PollWidgetComponent();
        $this->assertEquals('poll-widget', $comp->getName());
        $this->assertEquals('forum', $comp->getCategory());

        $html = $comp->render(['question' => 'Do you like tests?']);
        $this->assertStringContainsString('Do you like tests?', $html);
    }

    public function testSearchBoxComponent(): void
    {
        $comp = new SearchBoxComponent();
        $this->assertEquals('search-box', $comp->getName());
        $this->assertEquals('forum', $comp->getCategory());

        $html = $comp->render(['placeholder' => 'Search forum...']);
        $this->assertStringContainsString('Search forum...', $html);
    }

    public function testUserProfileCardComponent(): void
    {
        $comp = new UserProfileCardComponent();
        $this->assertEquals('user-profile', $comp->getName());
        $this->assertEquals('forum', $comp->getCategory());

        $html = $comp->render(['username' => 'TestUser']);
        $this->assertStringContainsString('TestUser', $html);
    }

    public function testHeroSectionTemplate(): void
    {
        $tpl = new HeroSectionTemplate();
        $this->assertEquals('hero-section', $tpl->getName());
        $this->assertEquals('hero', $tpl->getCategory());
        $this->assertIsArray($tpl->getLayout());
    }

    public function testFeaturesGridTemplate(): void
    {
        $tpl = new FeaturesGridTemplate();
        $this->assertEquals('features-grid', $tpl->getName());
        $this->assertEquals('features', $tpl->getCategory());
        $this->assertIsArray($tpl->getLayout());
    }

    public function testBreadcrumbRendering(): void
    {
        $htmlDash = Breadcrumb::render('admin.dashboard');
        $this->assertStringContainsString('<nav', $htmlDash);
        $this->assertStringContainsString('fa-chart-line', $htmlDash);

        $htmlCategories = Breadcrumb::render('categories');
        $this->assertStringContainsString('fa-folder-tree', $htmlCategories);

        $htmlCustom = Breadcrumb::render('custom_unknown_route');
        $this->assertStringContainsString('fa-layer-group', $htmlCustom);
    }
}
