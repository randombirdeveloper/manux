<?php

declare(strict_types=1);

namespace Tests\Integration\Theme;

use App\Core\Container;
use App\Services\ThemeResolutionService;
use App\View\Components\AlertComponent;
use App\View\Components\ComponentRegistry;
use App\View\TemplateEngine;
use App\View\Theme\StyleLoader;
use App\View\Theme\ThemePreviewToken;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;
use Twig\Sandbox\SecurityNotAllowedPropertyError;

final class ModularTwigThemeSystemTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/manux_modular_twig_' . bin2hex(random_bytes(4));
        mkdir($this->root . '/default/templates/layouts', 0755, true);
        mkdir($this->root . '/default/partials', 0755, true);
        mkdir($this->root . '/child/templates/layouts', 0755, true);
        mkdir($this->root . '/child/templates/threads', 0755, true);
        mkdir($this->root . '/child/templates/categories', 0755, true);
        mkdir($this->root . '/child/templates/partials', 0755, true);
        mkdir($this->root . '/child/templates/components', 0755, true);

        $this->createManifest('default', null, ['color' => ['primary' => '#111111']]);
        $this->createManifest('child', 'theme_default', ['color' => ['primary' => '#6366f1']]);
    }

    protected function tearDown(): void
    {
        unset($_GET['theme_preview'], $GLOBALS['_GET']['theme_preview']);
        $this->deleteDirectory($this->root);
    }

    public function testTwigNamespacesAndTemplateInheritanceWorkWithoutBasenameCollision(): void
    {
        file_put_contents(
            $this->root . '/default/templates/layouts/shell.twig',
            "<div class=\"shell\" data-theme=\"{{ _theme.slug }}\">{% block header %}BaseHeader{% endblock %}|{% block content %}{{ content() }}{% endblock %}</div>"
        );
        file_put_contents(
            $this->root . '/child/templates/layouts/main.twig',
            "{% extends '@base/layouts/shell.twig' %}{% block header %}ChildHeader({{ parent() }}){% endblock %}"
        );
        file_put_contents(
            $this->root . '/child/templates/threads/index.twig',
            "<section class=\"threads-index\">Threads:{{ thread.title }}:{{ theme_token('color.primary') }}</section>"
        );
        file_put_contents(
            $this->root . '/child/templates/categories/index.twig',
            "<section class=\"categories-index\">Categories:{{ category.name }}</section>"
        );

        $manager = new ThemeManager('child', $this->root);
        $engine = new TemplateEngine($manager);

        $threadObj = (object)['title' => 'Modular Twig Topic'];
        $categoryObj = (object)['name' => 'Announcements'];

        $threadsHtml = $engine->render('threads/index', ['thread' => $threadObj], 'layouts/main');
        $categoriesHtml = $engine->render('categories/index', ['category' => $categoryObj], 'layouts/main');

        self::assertStringContainsString('ChildHeader(BaseHeader)', $threadsHtml);
        self::assertStringContainsString('Threads:Modular Twig Topic:#6366f1', $threadsHtml);
        self::assertStringNotContainsString('Categories:', $threadsHtml);

        self::assertStringContainsString('ChildHeader(BaseHeader)', $categoriesHtml);
        self::assertStringContainsString('Categories:Announcements', $categoriesHtml);
        self::assertStringNotContainsString('Threads:', $categoriesHtml);
    }

    public function testSandboxBlocksSensitiveObjectPropertiesAndMagicProperties(): void
    {
        file_put_contents(
            $this->root . '/child/templates/threads/index.twig',
            "{{ unsafe.__secret }}"
        );

        $manager = new ThemeManager('child', $this->root);
        $engine = new TemplateEngine($manager);

        $this->expectException(SecurityNotAllowedPropertyError::class);
        $engine->render('threads/index', ['unsafe' => (object)['__secret' => 'hidden']], null);
    }

    public function testComponentAndPartialTwigOverridesSwitchCleanlyAtRuntime(): void
    {
        file_put_contents(
            $this->root . '/default/partials/feed-card.php',
            '<?php declare(strict_types=1); ?><div class="php-feed-card"><?= sanitize((string)($card["title"] ?? "")) ?></div>'
        );
        file_put_contents(
            $this->root . '/child/templates/partials/feed-card.twig',
            '<div class="twig-feed-card" data-theme="{{ _theme.slug }}">{{ card.title }}</div>'
        );
        file_put_contents(
            $this->root . '/child/templates/components/alert.twig',
            '<div class="twig-alert" data-variant="{{ props.variant ?? props.type }}">{{ props.title }}:{{ props.message }}</div>'
        );

        $container = Container::getInstance() ?? new Container();
        Container::setInstance($container);

        $manager = new ThemeManager('default', $this->root);
        $engine = new TemplateEngine($manager);
        $container->instance(ThemeManager::class, $manager);
        $container->instance(TemplateEngine::class, $engine);

        $registry = ComponentRegistry::getInstance();
        $registry->setTemplateEngine($engine);
        $registry->register(new AlertComponent());

        $defaultCard = render_partial('feed-card', ['card' => ['title' => 'Hello Default']]);
        self::assertStringContainsString('php-feed-card', $defaultCard);
        self::assertStringContainsString('Hello Default', $defaultCard);

        $defaultAlert = render_status_card(['variant' => 'info', 'title' => 'Notice', 'message' => 'Default PHP Alert']);
        self::assertStringContainsString('status-card--info', $defaultAlert);
        self::assertStringNotContainsString('twig-alert', $defaultAlert);

        $manager->setActiveTheme('child');

        $childCard = render_partial('feed-card', ['card' => ['title' => 'Hello Child Twig']]);
        self::assertStringContainsString('twig-feed-card', $childCard);
        self::assertStringContainsString('data-theme="child"', $childCard);
        self::assertStringContainsString('Hello Child Twig', $childCard);

        $childAlert = render_status_card(['variant' => 'success', 'title' => 'Saved', 'message' => 'Twig Override Active']);
        self::assertStringContainsString('twig-alert', $childAlert);
        self::assertStringContainsString('data-variant="success"', $childAlert);
        self::assertStringContainsString('Saved:Twig Override Active', $childAlert);

        $realManager = new ThemeManager('default');
        $container->instance(ThemeManager::class, $realManager);
        $container->instance(TemplateEngine::class, new TemplateEngine($realManager));
        $registry->setTemplateEngine($container->get(TemplateEngine::class));
    }

    public function testPreviewTokenQueryAndStyleLoaderDynamicThemeAssets(): void
    {
        mkdir($this->root . '/child/assets/css', 0755, true);
        file_put_contents($this->root . '/child/assets/css/theme.css', '.child-theme {}');

        $container = Container::getInstance() ?? new Container();
        Container::setInstance($container);

        $manager = new ThemeManager('default', $this->root);
        $container->instance(ThemeManager::class, $manager);
        $container->instance(TemplateEngine::class, new TemplateEngine($manager));

        $token = (new ThemePreviewToken())->sign('child', 600);
        $_GET['theme_preview'] = $token;
        $GLOBALS['_GET']['theme_preview'] = $token;

        $resolution = new ThemeResolutionService($manager);
        self::assertSame('child', $resolution->resolveTheme());
        self::assertSame('child', $manager->getActiveTheme());

        $loader = StyleLoader::getInstance();
        $loader->clear();
        $loader->loadDefaults('forum');
        self::assertTrue($loader->hasStyle('theme.child'));
        $stylesHtml = $loader->renderStyles();
        self::assertStringContainsString('id="style-theme.child"', $stylesHtml);
        self::assertStringContainsString('themes/child/assets/css/theme.css', $stylesHtml);

        unset($_GET['theme_preview'], $GLOBALS['_GET']['theme_preview']);
        $manager->setPreviewTheme(null);
        $manager->setActiveTheme('default');

        $loader->clear();
        $loader->loadDefaults('forum');
        self::assertFalse($loader->hasStyle('theme.child'));

        $realManager = new ThemeManager('default');
        $container->instance(ThemeManager::class, $realManager);
        $container->instance(TemplateEngine::class, new TemplateEngine($realManager));
    }

    private function createManifest(string $slug, ?string $parent, array $tokens): void
    {
        $directory = $this->root . '/' . $slug;
        file_put_contents($directory . '/tokens.json', (string)json_encode($tokens));
        file_put_contents($directory . '/theme.settings.schema.json', (string)json_encode([
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [],
        ]));
        file_put_contents($directory . '/extension.json', (string)json_encode([
            'id' => 'theme_' . $slug,
            'name' => ucfirst($slug),
            'type' => 'theme',
            'version' => '5.0.0',
            'contractVersion' => '4.0',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => $parent === null ? [] : ['theme_default'], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
            'contributions' => ['commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [], 'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => []],
            'capabilities' => ['views', 'assets'],
            'theme' => [
                'apiVersion' => '5.0',
                'slug' => $slug,
                'parent' => $parent,
                'engine' => 'twig',
                'templates' => 'templates',
                'assets' => 'assets',
                'tokens' => 'tokens.json',
                'settingsSchema' => 'theme.settings.schema.json',
                'supports' => ['responsive'],
                'regions' => ['header', 'footer'],
                'defaults' => [],
            ],
        ]));
    }

    private function deleteDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}
