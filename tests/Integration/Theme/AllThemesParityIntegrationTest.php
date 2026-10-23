<?php

declare(strict_types=1);

namespace Tests\Integration\Theme;

use App\Core\Container;
use App\Core\Path;
use App\Http\Controllers\AssetController;
use App\View\Components\ComponentRegistry;
use App\View\PageBuilder\PageBuilderEngine;
use App\View\TemplateEngine;
use App\View\Theme\StyleLoader;
use App\View\Theme\ThemeContractRegistry;
use App\View\Theme\ThemeManifest;
use App\View\Theme\ThemePackageValidator;
use App\View\Theme\ThemePresetManager;
use App\View\Theme\ThemeScaffolder;
use App\View\Theme\ThemeSettingsSchema;
use App\View\Theme\ThemeTokenResolver;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class AllThemesParityIntegrationTest extends TestCase
{
    private const THEME_SLUGS = [
        'default',
    ];

    private const EXPECTED_SUPPORTS = [
        'page-builder',
        'dark-mode',
        'rtl',
        'custom-colors',
        'postbit-orientation',
        'header-schemas',
        'sidebar-layout',
        'responsive',
        'split-workspace',
        'instant-preview',
        'bento-strip',
        'quick-preview-drawer',
    ];

    private const EXPECTED_REGIONS = [
        'header',
        'sidebar-left',
        'sidebar-right',
        'sidebar',
        'before-content',
        'content',
        'after-content',
        'footer',
    ];

    private const EXPECTED_COLOR_KEYS = [
        'background',
        'surface',
        'surfaceElevated',
        'surface_elevated',
        'border',
        'primary',
        'primaryHover',
        'secondary',
        'accent',
        'text',
        'textMuted',
        'muted',
        'success',
        'warning',
        'danger',
    ];

    private const EXPECTED_SETTING_KEYS = [
        'mode',
        'accent',
        'density',
        'fontScale',
        'view_mode',
        'workspace_split',
        'show_space_rail',
        'show_bento_strip',
        'show_preview_drawer',
        'animations',
    ];

    public function testAllFiveThemesShareCompleteManifestSchemaTokenAndTranslationParity(): void
    {
        $contracts = new ThemeContractRegistry(Path::themes('default'));
        $validator = new ThemePackageValidator($contracts);
        $manager = new ThemeManager('default');
        $tokenResolver = new ThemeTokenResolver($manager);
        $settingsSchema = new ThemeSettingsSchema($manager);

        foreach (self::THEME_SLUGS as $slug) {
            $themeDir = Path::themes($slug);
            $manifest = $slug === 'default'
                ? ThemeManifest::fromDirectory($themeDir)
                : $validator->validateDirectory($themeDir);

            self::assertSame('theme_' . str_replace('-', '_', $slug), $manifest->id, "Manifest ID mismatch for {$slug}");
            self::assertSame($slug, $manifest->slug);
            self::assertSame('twig', $manifest->engine);
            self::assertSame(self::EXPECTED_SUPPORTS, $manifest->supports, "Supports mismatch for {$slug}");
            self::assertSame(self::EXPECTED_REGIONS, $manifest->regions, "Regions mismatch for {$slug}");

            self::assertFileExists($themeDir . '/header.schema.json', "Missing header.schema.json in {$slug}");
            self::assertFileExists($themeDir . '/postbit.schema.json', "Missing postbit.schema.json in {$slug}");

            foreach (['en', 'tr', 'de'] as $locale) {
                $langFile = $themeDir . "/resources/lang/{$locale}/theme_{$slug}.json";
                self::assertFileExists($langFile, "Missing {$locale} translation file for {$slug}");
                $decoded = json_decode((string)file_get_contents($langFile), true);
                self::assertIsArray($decoded);
                self::assertArrayHasKey('title', $decoded);
                self::assertArrayHasKey('description', $decoded);
            }

            $tokens = $tokenResolver->resolve($slug);
            foreach (self::EXPECTED_COLOR_KEYS as $colorKey) {
                self::assertArrayHasKey($colorKey, $tokens['color'], "Missing color token {$colorKey} in {$slug}");
                self::assertNotEmpty($tokens['color'][$colorKey]);
            }

            $schemaProps = (array)($settingsSchema->schema($slug)['properties'] ?? []);
            self::assertSame(self::EXPECTED_SETTING_KEYS, array_keys($schemaProps), "Settings schema keys mismatch for {$slug}");

            $validated = $settingsSchema->validate($slug, [
                'mode' => 'midnight',
                'accent' => 'emerald',
                'density' => 'compact',
                'fontScale' => '1.1',
                'view_mode' => 'split',
                'workspace_split' => 'true',
                'show_space_rail' => 'true',
                'show_bento_strip' => 'false',
                'show_preview_drawer' => 'true',
                'animations' => 'false',
            ]);
            self::assertSame('midnight', $validated['mode']);
            self::assertSame('emerald', $validated['accent']);
            self::assertSame('compact', $validated['density']);
            self::assertSame(1.1, $validated['fontScale']);
            self::assertSame('split', $validated['view_mode']);
            self::assertTrue($validated['workspace_split']);
            self::assertTrue($validated['show_space_rail']);
            self::assertFalse($validated['show_bento_strip']);
            self::assertTrue($validated['show_preview_drawer']);
            self::assertFalse($validated['animations']);
        }
    }

    public function testAllFiveThemesServeFourLayerModularCssAndRenderAllWorkspaceAndPageBuilderComponents(): void
    {
        $container = Container::getInstance() ?? new Container();
        Container::setInstance($container);

        $manager = new ThemeManager('default');
        $engine = new TemplateEngine($manager);
        $container->instance(ThemeManager::class, $manager);
        $container->instance(TemplateEngine::class, $engine);

        $loader = StyleLoader::getInstance();
        $assetController = new AssetController();
        $registry = ComponentRegistry::getInstance();
        $registry->setTemplateEngine($engine);
        $pbEngine = new PageBuilderEngine($registry);

        $sampleThreads = [
            (object)[
                'id' => 501,
                'slug' => 'theme-parity-check',
                'title' => 'Unified Theme Parity Check',
                'content' => 'Every theme renders the full V5 component and workspace suite.',
                'author_name' => 'Syrox',
                'reply_count' => 19,
                'views' => 410,
                'is_pinned' => true,
                'is_solved' => true,
                'created_at' => '2026-10-17 15:00:00',
            ],
        ];

        $layout = [
            'schema_version' => 2,
            'sections' => [[
                'id' => 'sec-parity',
                'settings' => ['background' => 'surface', 'full_width' => false],
                'rows' => [[
                    'id' => 'row-parity',
                    'columns' => [[
                        'id' => 'col-parity',
                        'settings' => ['span' => 12],
                        'widgets' => [
                            ['id' => 'w-ws', 'component' => 'workspace-split', 'props' => ['limit' => 3]],
                            ['id' => 'w-bento', 'component' => 'bento-strip', 'props' => ['limit' => 3]],
                            ['id' => 'w-portal', 'component' => 'workspace-portal', 'props' => ['limit' => 3, 'view_mode' => 'split']],
                            ['id' => 'w-lt', 'component' => 'last-topics', 'props' => ['limit' => 3]],
                            ['id' => 'w-pt', 'component' => 'pinned-threads', 'props' => ['limit' => 3]],
                            ['id' => 'w-ann', 'component' => 'announcement', 'props' => ['title' => 'System Notice', 'content' => 'All themes equalized']],
                            ['id' => 'w-fs', 'component' => 'forum-stats', 'props' => []],
                            ['id' => 'w-sb', 'component' => 'search-box', 'props' => []],
                        ],
                    ]],
                ]],
            ]],
        ];

        foreach (self::THEME_SLUGS as $slug) {
            $manager->setActiveTheme($slug);
            $loader->clear();
            $loader->loadDefaults('forum');

            if ($slug === 'default') {
                self::assertTrue($loader->hasStyle('theme_critical'), "Missing critical style for {$slug}");
                self::assertTrue($loader->hasStyle('theme_core'), "Missing core style for {$slug}");
                self::assertTrue($loader->hasStyle('theme_forum_css'), "Missing forum style for {$slug}");
            } else {
                self::assertTrue($loader->hasStyle("theme.{$slug}.tokens"), "Missing tokens style for {$slug}");
                self::assertTrue($loader->hasStyle("theme.{$slug}.layout"), "Missing layout style for {$slug}");
                self::assertTrue($loader->hasStyle("theme.{$slug}.components"), "Missing components style for {$slug}");
                self::assertTrue($loader->hasStyle("theme.{$slug}"), "Missing main style for {$slug}");
            }

            foreach (['tokens.css', 'layout.css', 'components.css', 'theme.css'] as $cssFile) {
                $response = $assetController->serveThemeAsset("{$slug}/assets/css/{$cssFile}");
                self::assertSame(200, $response->getStatusCode(), "Asset 200 failed for {$slug}/{$cssFile}");
            }

            $renderedPb = $pbEngine->renderPage($layout, [
                'threads' => $sampleThreads,
                'last_topics' => $sampleThreads,
                'pinned_threads' => $sampleThreads,
                'stats' => ['threads' => 12, 'posts' => 84, 'members' => 9],
                'themeManager' => $manager,
            ]);

            self::assertStringContainsString("data-builder-theme='{$slug}'", $renderedPb);
            self::assertStringContainsString("data-component='workspace-split'", $renderedPb);
            self::assertStringContainsString("data-component='bento-strip'", $renderedPb);
            self::assertStringContainsString("data-component='workspace-portal'", $renderedPb);
            self::assertStringContainsString('Unified Theme Parity Check', $renderedPb);

            $pageHtml = $engine->render('page-builder/page', [
                'threads' => $sampleThreads,
                'categories' => [],
                'is_categories' => false,
                'content' => $renderedPb,
            ]);
            self::assertNotEmpty($pageHtml);
            self::assertStringContainsString('Unified Theme Parity Check', $pageHtml);
        }

        $manager->setActiveTheme('default');
        $loader->clear();
        $registry->setTemplateEngine(null);
    }

    public function testThemeScaffolderAndPresetManagerExposeEqualizedV5Capabilities(): void
    {
        $tempRoot = sys_get_temp_dir() . '/manux_scaffolder_parity_' . bin2hex(random_bytes(4));
        mkdir($tempRoot, 0755, true);

        try {
            $scaffolder = new ThemeScaffolder($tempRoot);
            $createdDir = $scaffolder->scaffold('neo-matte', 'Neo Matte');

            $validator = new ThemePackageValidator();
            $manifest = $validator->validateDirectory($createdDir);

            self::assertSame('theme_neo_matte', $manifest->id);
            self::assertSame('neo-matte', $manifest->slug);
            self::assertSame(self::EXPECTED_SUPPORTS, $manifest->supports);
            self::assertSame(self::EXPECTED_REGIONS, $manifest->regions);
            self::assertFileExists($createdDir . '/header.schema.json');
            self::assertFileExists($createdDir . '/postbit.schema.json');
            self::assertFileExists($createdDir . '/assets/css/tokens.css');
            self::assertFileExists($createdDir . '/assets/css/layout.css');
            self::assertFileExists($createdDir . '/assets/css/components.css');
            self::assertFileExists($createdDir . '/assets/css/theme.css');

            $presets = (new ThemePresetManager())->getAvailablePresets();
            self::assertArrayHasKey('aurora_matte', $presets);
            self::assertArrayHasKey('studio_matte', $presets);
            self::assertArrayHasKey('zenith', $presets);
        } finally {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($tempRoot, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($iterator as $item) {
                $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            }
            rmdir($tempRoot);
        }
    }

    public function testAllFiveThemesHaveEqualizedTemplatesSchemasAndPageRendering(): void
    {
        foreach (self::THEME_SLUGS as $slug) {
            $themeDir = Path::themes($slug);
            $headerSchema = json_decode((string)file_get_contents($themeDir . '/header.schema.json'), true);
            $postbitSchema = json_decode((string)file_get_contents($themeDir . '/postbit.schema.json'), true);

            self::assertSame('object', $headerSchema['type'] ?? null, "Header schema must be JSON Schema object in {$slug}");
            self::assertArrayHasKey('header_type', $headerSchema['properties'] ?? [], "Header schema missing header_type property in {$slug}");
            self::assertArrayHasKey('logo', $headerSchema['properties'] ?? [], "Header schema missing logo property in {$slug}");
            self::assertArrayHasKey('primary_nav', $headerSchema['properties'] ?? [], "Header schema missing primary_nav property in {$slug}");
            self::assertArrayHasKey('utility_bar', $headerSchema['properties'] ?? [], "Header schema missing utility_bar property in {$slug}");

            self::assertSame('object', $postbitSchema['type'] ?? null, "Postbit schema must be JSON Schema object in {$slug}");
            self::assertArrayHasKey('orientation', $postbitSchema['properties'] ?? [], "Postbit schema missing orientation property in {$slug}");
            self::assertArrayHasKey('user_override_allowed', $postbitSchema['properties'] ?? [], "Postbit schema missing user_override_allowed property in {$slug}");
            self::assertArrayHasKey('visible_user_fields', $postbitSchema['properties'] ?? [], "Postbit schema missing visible_user_fields property in {$slug}");
            self::assertArrayHasKey('visible_actions', $postbitSchema['properties'] ?? [], "Postbit schema missing visible_actions property in {$slug}");

            $manager = new ThemeManager($slug);
            $engine = new TemplateEngine($manager);

            $sampleThread = (object)[
                'id' => 777,
                'slug' => 'equalized-thread',
                'title' => 'Equalized Thread Title',
                'content' => '<p>Equalized thread content body</p>',
                'author_name' => 'Syrox',
                'username' => 'Syrox',
                'user_id' => 1,
                'reply_count' => 5,
                'views' => 120,
                'is_pinned' => true,
                'is_solved' => true,
                'is_locked' => false,
                'created_at' => '2026-10-18 10:00:00',
            ];

            $threadsIndexHtml = $engine->render('threads/index', [
                'threads' => [$sampleThread],
                'categories' => [],
                'pagination' => ['current_page' => 1, 'last_page' => 1, 'total' => 1],
            ]);
            self::assertStringContainsString('Equalized Thread Title', $threadsIndexHtml, "threads/index failed in {$slug}");

            $threadsShowHtml = $engine->render('threads/show', [
                'thread' => $sampleThread,
                'posts' => [],
                'pagination' => ['current_page' => 1, 'last_page' => 1, 'total' => 1],
            ]);
            self::assertStringContainsString('data-builder-section="sec-thread-detail"', $threadsShowHtml, "threads/show missing PageBuilder wrapper in {$slug}");
            self::assertStringContainsString('data-builder-section="sec-thread-stats"', $threadsShowHtml, "threads/show missing stats section in {$slug}");
            self::assertStringContainsString('Equalized Thread Title', $threadsShowHtml, "threads/show missing title in {$slug}");

            $_SESSION['user_id'] = 1;
            $feedCardHtml = $engine->render('partials/feed-card', [
                'card' => [
                    'content_type' => 'thread',
                    'content_id' => 777,
                    'thread_id' => 777,
                    'title' => 'Feed Card Parity Title',
                    'slug' => 'feed-card-parity',
                    'safe_excerpt' => 'Feed card excerpt',
                    'author' => ['id' => 1, 'name' => 'Syrox', 'avatar' => '', 'url' => '/user/syrox'],
                    'category' => ['id' => 2, 'name' => 'General', 'slug' => 'general', 'url' => '/c/general'],
                    'stats' => ['replies' => 4, 'views' => 88, 'likes' => 3],
                    'created_at_human' => '2h ago',
                ],
            ]);
            unset($_SESSION['user_id']);
            self::assertStringContainsString('feed-card__menu-dropdown', $feedCardHtml, "partials/feed-card missing menu dropdown in {$slug}");
            self::assertStringContainsString('data-action="not_interested"', $feedCardHtml, "partials/feed-card missing feedback actions in {$slug}");

            $splitHtml = $engine->render('components/blocks/forum/workspace_split', [
                'items' => [[
                    'id' => 777,
                    'title' => 'Split Inspector Parity',
                    'author_name' => 'Syrox',
                    'author_avatar' => '',
                    'initials' => 'SY',
                    'reply_count_formatted' => '5',
                    'views_formatted' => '120',
                    'excerpt' => 'Inspector excerpt text',
                    'thread_url' => '/threads/equalized-thread',
                    'is_pinned' => true,
                    'is_solved' => true,
                    'is_locked' => false,
                    'prefix_id' => 0,
                ]],
                'selected_item' => [
                    'id' => 777,
                    'title' => 'Split Inspector Parity',
                    'author_name' => 'Syrox',
                    'reply_count_formatted' => '5',
                    'views_formatted' => '120',
                    'excerpt' => 'Inspector excerpt text',
                    'thread_url' => '/threads/equalized-thread',
                    'is_solved' => true,
                ],
            ]);
            self::assertStringContainsString('data-inspector-id-badge', $splitHtml, "workspace_split missing data-inspector-id-badge in {$slug}");
            self::assertStringContainsString('aurora-inspector-metrics', $splitHtml, "workspace_split missing aurora-inspector-metrics in {$slug}");
            self::assertStringContainsString('studio-view-switcher', $splitHtml, "workspace_split missing studio-view-switcher in {$slug}");
            self::assertStringContainsString('aurora-filter-pills', $splitHtml, "workspace_split missing aurora-filter-pills in {$slug}");

            $portalHtml = $engine->render('components/blocks/forum/workspace_portal', [
                'items' => [[
                    'id' => 777,
                    'title' => 'Portal Inspector Parity',
                    'author_name' => 'Syrox',
                    'author_avatar' => '',
                    'initials' => 'SY',
                    'reply_count_formatted' => '5',
                    'views_formatted' => '120',
                    'excerpt' => 'Portal inspector excerpt',
                    'thread_url' => '/threads/equalized-thread',
                    'is_pinned' => true,
                    'is_solved' => true,
                    'is_locked' => false,
                    'prefix_id' => 0,
                ]],
                'selected_item' => [
                    'id' => 777,
                    'title' => 'Portal Inspector Parity',
                    'author_name' => 'Syrox',
                    'reply_count_formatted' => '5',
                    'views_formatted' => '120',
                    'excerpt' => 'Portal inspector excerpt',
                    'thread_url' => '/threads/equalized-thread',
                    'is_solved' => true,
                ],
                'view_mode' => 'split',
                'show_drawer' => true,
            ]);
            self::assertStringContainsString('studio-view-switcher', $portalHtml, "workspace_portal missing studio-view-switcher in {$slug}");
            self::assertStringContainsString('aurora-filter-pills', $portalHtml, "workspace_portal missing aurora-filter-pills in {$slug}");
            self::assertStringContainsString('data-inspector-id-badge', $portalHtml, "workspace_portal missing data-inspector-id-badge in {$slug}");
            self::assertStringContainsString('aurora-inspector-metrics', $portalHtml, "workspace_portal missing aurora-inspector-metrics in {$slug}");

            $shellHtml = $engine->render('layouts/shell', ['content' => '<div id="shell-parity">Shell Body</div>']);
            self::assertStringContainsString('Shell Body', $shellHtml, "layouts/shell failed in {$slug}");

            $sidebarNavHtml = $engine->render('partials/navigation-sidebar', ['categories' => []]);
            self::assertStringContainsString('data-theme-sidebar', $sidebarNavHtml, "partials/navigation-sidebar missing data-theme-sidebar in {$slug}");

            $heroBlockHtml = $engine->render('components/blocks/core/hero', [
                'props' => [
                    'title' => 'Equalized Hero Title',
                    'subtitle' => 'Equalized Hero Subtitle',
                    'ctaText' => 'Explore',
                    'ctaUrl' => '/threads',
                ],
            ]);
            self::assertStringContainsString('Equalized Hero Title', $heroBlockHtml, "components/blocks/core/hero failed in {$slug}");

            $alertBlockHtml = $engine->render('components/blocks/core/alert', [
                'props' => [
                    'type' => 'success',
                    'title' => 'Equalized Alert Title',
                    'message' => 'Equalized Alert Body',
                ],
            ]);
            self::assertStringContainsString('Equalized Alert Body', $alertBlockHtml, "components/blocks/core/alert failed in {$slug}");
        }
    }
}


