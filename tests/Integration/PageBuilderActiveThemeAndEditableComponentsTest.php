<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Domain\Entities\Category;
use App\Plugins\PageBuilderPlugin\Entities\CustomPage;
use App\Plugins\PageBuilderPlugin\Services\CustomPageRenderer;
use App\View\Components\AlertComponent;
use App\View\Components\ComponentRegistry;
use App\View\Components\Forum\CategoryListComponent;
use App\View\Components\Forum\ForumStatsComponent;
use App\View\Components\Forum\LeaderboardComponent;
use App\View\Components\Forum\SearchBoxComponent;
use App\View\Components\HeroComponent;
use App\View\PageBuilder\PageBuilderEngine;
use App\View\TemplateEngine;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class PageBuilderActiveThemeAndEditableComponentsTest extends TestCase
{
    private ComponentRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = ComponentRegistry::getInstance();
        $this->registry->clear();
        $this->registry->register(new HeroComponent());
        $this->registry->register(new AlertComponent());
        $this->registry->register(new CategoryListComponent());
        $this->registry->register(new ForumStatsComponent());
        $this->registry->register(new LeaderboardComponent());
        $this->registry->register(new SearchBoxComponent());
    }

    protected function tearDown(): void
    {
        unset($_SESSION['user_id'], $_SESSION['username']);
        $this->registry->setTemplateEngine(null);
        parent::tearDown();
    }

    public function testPageBuilderEngineUsesActiveThemeTwigComponentOverride(): void
    {
        $themesPath = sys_get_temp_dir() . '/manux_pb_theme_' . uniqid('', true);
        mkdir($themesPath, 0755, true);
        $scaffolder = new \App\View\Theme\ThemeScaffolder($themesPath);
        $scaffolder->scaffold('default', 'Default');
        $childDir = $scaffolder->scaffold('zenith', 'Zenith');
        file_put_contents(
            $childDir . '/templates/components/hero.twig',
            '<section class="hero hero--zenith"><h1>{{ props.title }}</h1><p>{{ props.subtitle }}</p></section>'
        );

        try {
            $themeManager = new ThemeManager('zenith', $themesPath);
            $templateEngine = new TemplateEngine($themeManager);
            $this->registry->setTemplateEngine($templateEngine);

            $engine = new PageBuilderEngine($this->registry);
            $html = $engine->renderPage([
                'sections' => [
                    [
                        'id' => 'sec-hero',
                        'visible' => true,
                        'columns' => [
                            [
                                'span' => 12,
                                'widgets' => [
                                    [
                                        'component' => 'hero',
                                        'visible' => true,
                                        'props' => [
                                            'title' => 'Zenith Özel Başlık',
                                            'subtitle' => 'Zenith Alt Başlık',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

            self::assertStringContainsString('hero--zenith', $html);
            self::assertStringContainsString('Zenith Özel Başlık', $html);
            self::assertStringContainsString('Zenith Alt Başlık', $html);
        } finally {
            (new \App\Core\ExtensionArchiveManager())->cleanupDirectory($themesPath);
        }
    }

    public function testPageBuilderEngineHonorsVisibilityFlagsAcrossSectionsColumnsAndWidgets(): void
    {
        $engine = new PageBuilderEngine($this->registry);
        $html = $engine->renderPage([
            'sections' => [
                [
                    'id' => 'sec-hidden',
                    'visible' => false,
                    'columns' => [
                        [
                            'span' => 12,
                            'widgets' => [
                                [
                                    'component' => 'alert',
                                    'props' => ['message' => 'Hidden Section Message'],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'sec-visible',
                    'visible' => true,
                    'columns' => [
                        [
                            'span' => 6,
                            'visible' => false,
                            'widgets' => [
                                [
                                    'component' => 'alert',
                                    'props' => ['message' => 'Hidden Column Message'],
                                ],
                            ],
                        ],
                        [
                            'span' => 6,
                            'visible' => true,
                            'widgets' => [
                                [
                                    'component' => 'alert',
                                    'visible' => false,
                                    'props' => ['message' => 'Hidden Widget Message'],
                                ],
                                [
                                    'component' => 'alert',
                                    'visible' => true,
                                    'props' => ['message' => 'Visible Widget Message'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        self::assertStringNotContainsString('Hidden Section Message', $html);
        self::assertStringNotContainsString('Hidden Column Message', $html);
        self::assertStringNotContainsString('Hidden Widget Message', $html);
        self::assertStringContainsString('Visible Widget Message', $html);
    }

    public function testHeroComponentHonorsCustomTextsInLoggedInMode(): void
    {
        $_SESSION['user_id'] = 42;
        $_SESSION['username'] = 'Tester';

        $hero = new HeroComponent();
        $html = $hero->render([
            'title' => 'Özel Üye Başlığı',
            'subtitle' => 'Özel Üye Açıklaması',
            'eyebrow' => 'Özel Rozet',
            'cta_primary_text' => 'Hemen Keşfet',
        ]);

        self::assertStringContainsString('Özel Üye Başlığı', $html);
        self::assertStringContainsString('Özel Üye Açıklaması', $html);
        self::assertStringContainsString('Özel Rozet', $html);
        self::assertStringContainsString('Hemen Keşfet', $html);
    }

    public function testCategoryListForumStatsLeaderboardAndSearchBoxHonorEditableTextProps(): void
    {
        $cat = new Category();
        $cat->id = 1;
        $cat->name = 'Genel Sohbet';
        $cat->slug = 'genel-sohbet';
        $cat->homepage_variant = 'standard';

        $animeCat = new Category();
        $animeCat->id = 2;
        $animeCat->name = 'One Piece';
        $animeCat->slug = 'one-piece';
        $animeCat->homepage_variant = 'anime';

        $categoryHtml = (new CategoryListComponent())->render([
            'layout' => 'showcase',
            'title' => 'Özel Topluluk Başlığı',
            'subtitle' => 'Özel Topluluk Açıklaması',
            'anime_title' => 'Özel Anime Başlığı',
            'anime_description' => 'Özel Anime Açıklaması',
        ], [
            'categories' => [$cat, $animeCat],
        ]);

        self::assertStringContainsString('Özel Topluluk Başlığı', $categoryHtml);
        self::assertStringContainsString('Özel Topluluk Açıklaması', $categoryHtml);
        self::assertStringContainsString('Özel Anime Başlığı', $categoryHtml);
        self::assertStringContainsString('Özel Anime Açıklaması', $categoryHtml);

        $statsHtml = (new ForumStatsComponent())->render([
            'title' => 'Canlı İstatistikler Başlığı',
        ]);
        self::assertStringContainsString('Canlı İstatistikler Başlığı', $statsHtml);

        $leaderboardHtml = (new LeaderboardComponent())->render([
            'title' => 'Şampiyonlar Ligi',
        ]);
        self::assertStringContainsString('Şampiyonlar Ligi', $leaderboardHtml);

        $searchHtml = (new SearchBoxComponent())->render([
            'placeholder' => 'Forumda hızlıca ara...',
            'button_text' => 'Şimdi Bul',
        ]);
        self::assertStringContainsString('Forumda hızlıca ara...', $searchHtml);
        self::assertStringContainsString('Şimdi Bul', $searchHtml);
    }

    public function testCustomPageRendererSupportsSectionsAndBlocksWithVisibilityToggles(): void
    {
        $renderer = new CustomPageRenderer($this->registry, new PageBuilderEngine($this->registry));

        $page = new CustomPage();
        $page->title = 'Test Sayfası';
        $page->slug = 'test-sayfasi';
        $page->content_json = json_encode([
            'blocks' => [
                [
                    'type' => 'alert',
                    'visible' => false,
                    'props' => ['message' => 'Gizli Blok Mesajı'],
                ],
                [
                    'type' => 'alert',
                    'visible' => true,
                    'props' => ['message' => 'Açık Blok Mesajı'],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE) ?: '';

        $html = $renderer->render($page);
        self::assertStringNotContainsString('Gizli Blok Mesajı', $html);
        self::assertStringContainsString('Açık Blok Mesajı', $html);
    }
}
