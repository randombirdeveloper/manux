<?php

declare(strict_types=1);

namespace Tests\Integration\Theme;

use App\Application\Admin\Themes\ThemeAdminService;
use App\Console\Commands\Theme\ThemeContractsCommand;
use App\Console\Commands\Theme\ThemeDevCommand;
use App\Core\Container;
use App\I18n\Translator;
use App\View\Components\ComponentInterface;
use App\View\Components\ComponentRegistry;
use App\View\TemplateEngine;
use App\View\Theme\ThemePreviewToken;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class ThemeV5LifecycleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/theme-v5-lifecycle-' . bin2hex(random_bytes(8));
        mkdir($this->root, 0755, true);
        $this->createTheme('default', null, ['color' => ['primary' => '#111111']]);
        $this->createTheme('child', 'theme_default', ['color' => ['primary' => '#222222']]);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->root);
    }

    public function testSignedPreviewTokenActivatesPreviewAndRejectsExpiredOrMismatchedSubject(): void
    {
        $signer = new ThemePreviewToken('test-secret-key-for-v5-preview');
        $token = $signer->sign('child', 300, 'admin-42');

        $verified = $signer->verify($token, 'admin-42');
        self::assertSame('child', $verified);
        self::assertNull($signer->verify($token, 'other-user'));

        $expired = $signer->sign('child', -10, 'admin-42');
        self::assertNull($signer->verify($expired, 'admin-42'));

        $manager = new ThemeManager('default', $this->root);
        self::assertTrue($manager->applyPreviewToken($token, 'admin-42', $signer));
        self::assertTrue($manager->getContext()->preview);
        self::assertSame('child', $manager->getActiveTheme());
    }

    public function testActiveThemeTwigComponentOverrideTakesPrecedenceOverPhpComponentClass(): void
    {
        mkdir($this->root . '/child/templates/components', 0755, true);
        file_put_contents($this->root . '/child/templates/components/badge.twig', '<span class="twig-badge">{{ props.label }}</span>');

        $manager = new ThemeManager('child', $this->root);
        $engine = new TemplateEngine($manager);
        $registry = new ComponentRegistry($engine);

        $phpComponent = new class () implements ComponentInterface {
            public function getName(): string
            {
                return 'badge';
            }

            public function getCategory(): string
            {
                return 'general';
            }

            public function getIcon(): string
            {
                return 'tag';
            }

            public function getDefaultProps(): array
            {
                return [];
            }

            public function getEditableProps(): array
            {
                return [];
            }

            public function render(array $props = [], array $slots = []): string
            {
                return '<span class="php-badge">' . ($props['label'] ?? '') . '</span>';
            }

            public function renderEditor(array $props = []): string
            {
                return '';
            }
        };
        $registry->register($phpComponent);

        self::assertSame('<span class="twig-badge">V5</span>', $registry->render('badge', ['label' => 'V5']));
    }

    public function testLoadPartialRendersChildThemeTwigOverrideViaTemplateEngine(): void
    {
        mkdir($this->root . '/child/templates/partials', 0755, true);
        file_put_contents($this->root . '/child/templates/partials/banner.twig', '<div class="child-banner">{{ headline }}</div>');

        $manager = new ThemeManager('child', $this->root);
        $engine = new TemplateEngine($manager);
        $container = Container::getInstance();
        $previousManager = $container->has(ThemeManager::class) ? $container->get(ThemeManager::class) : null;
        $previousEngine = $container->has(TemplateEngine::class) ? $container->get(TemplateEngine::class) : null;

        $container->instance(ThemeManager::class, $manager);
        $container->instance(TemplateEngine::class, $engine);

        try {
            ob_start();
            load_partial('banner', ['headline' => 'Hello Twig Partial']);
            $output = (string)ob_get_clean();
            self::assertSame('<div class="child-banner">Hello Twig Partial</div>', $output);
        } finally {
            if ($previousManager !== null) {
                $container->instance(ThemeManager::class, $previousManager);
            }
            if ($previousEngine !== null) {
                $container->instance(TemplateEngine::class, $previousEngine);
            }
        }
    }

    public function testAtomicActivationRollsBackWhenChildThemeHasInvalidTwigOverride(): void
    {
        mkdir($this->root . '/default/templates/errors', 0755, true);
        file_put_contents($this->root . '/default/templates/errors/content-missing.twig', 'Base missing');

        mkdir($this->root . '/child/templates/errors', 0755, true);
        file_put_contents($this->root . '/child/templates/errors/content-missing.twig', '{{ unclosed_twig_tag ');

        $manager = new ThemeManager('default', $this->root);
        $service = new ThemeAdminService($manager);

        try {
            $service->activateTheme('child');
            self::fail('Expected runtime exception for broken Twig syntax during activation.');
        } catch (\Throwable) {
            self::assertSame('default', $manager->getActiveTheme());
        }
    }

    public function testReferenceThemeProvidesTwigOverridesAndPassesDevAndContractsCommands(): void
    {
        mkdir($this->root . '/child/templates/errors', 0755, true);
        mkdir($this->root . '/child/templates/components/cards', 0755, true);
        file_put_contents($this->root . '/child/templates/errors/content-missing.twig', 'Missing');
        file_put_contents($this->root . '/child/templates/components/cards/content-card.twig', 'Card');

        $manager = new ThemeManager('child', $this->root);
        self::assertStringEndsWith(
            '/child/templates/errors/content-missing.twig',
            (string)$manager->resolveTemplate('errors/content-missing')
        );
        self::assertStringEndsWith(
            '/child/templates/components/cards/content-card.twig',
            (string)$manager->resolveTemplate('components/cards/content-card')
        );

        $translator = new Translator('en', 'en');
        ob_start();
        $devExit = (new ThemeDevCommand($translator))->execute(['default']);
        $devOutput = (string)ob_get_clean();
        self::assertSame(0, $devExit);
        self::assertStringContainsString('/?theme_preview=', $devOutput);

        ob_start();
        $contractsExit = (new ThemeContractsCommand($translator))->execute(['--json']);
        $contractsOutput = (string)ob_get_clean();
        self::assertSame(0, $contractsExit);
        $decoded = json_decode($contractsOutput, true);
        self::assertIsArray($decoded);
        self::assertArrayHasKey('contracts', $decoded);
        self::assertNotEmpty($decoded['contracts']);
    }

    private function createTheme(string $slug, ?string $parent, array $tokens): void
    {
        $directory = $this->root . '/' . $slug;
        mkdir($directory, 0755, true);
        file_put_contents($directory . '/tokens.json', (string)json_encode($tokens));
        file_put_contents($directory . '/theme.settings.schema.json', (string)json_encode([
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'density' => ['type' => 'string', 'enum' => ['compact', 'comfortable'], 'default' => 'comfortable'],
            ],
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
