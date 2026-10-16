<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Exceptions\ValidationException;
use App\View\TemplateEngine;
use App\View\Components\ComponentContract;
use App\View\Components\ComponentRegistry;
use App\View\Theme\ThemePackageValidator;
use App\View\Theme\ThemeScaffolder;
use App\View\Theme\ThemeSettingsSchema;
use App\View\Theme\ThemeCompiler;
use App\View\Theme\ThemeContractRegistry;
use App\View\Theme\ThemeTokenResolver;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class ThemeV5ContractTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/theme-v5-' . bin2hex(random_bytes(8));
        mkdir($this->root, 0755, true);
        $this->createTheme('default', null, ['color' => ['primary' => '#111111', 'text' => '#ffffff']]);
        $this->createTheme('child', 'theme_default', ['color' => ['primary' => '#222222']]);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->root);
    }

    public function testTwigOverrideAndBaseFallbackUseOneResolver(): void
    {
        mkdir($this->root . '/default/templates/admin', 0755, true);
        mkdir($this->root . '/child/templates/admin', 0755, true);
        file_put_contents($this->root . '/default/templates/page.twig', 'Base {{ title }}');
        file_put_contents($this->root . '/child/templates/page.twig', 'Child {{ title }}');
        file_put_contents($this->root . '/child/templates/settings.twig', '{{ _theme.settings.density }}');
        file_put_contents($this->root . '/default/templates/admin/page.twig', 'System {{ title }}');
        file_put_contents($this->root . '/child/templates/admin/page.twig', 'Unsafe {{ title }}');

        $manager = new ThemeManager('child', $this->root);
        $engine = new TemplateEngine($manager);

        self::assertSame('Child Hello', $engine->render('page', ['title' => 'Hello']));
        self::assertSame('comfortable', $engine->render('settings'));
        self::assertSame('System Hello', $engine->render('admin/page', ['title' => 'Hello']));
    }

    public function testTokensAndTypedSettingsFollowThemeContract(): void
    {
        $manager = new ThemeManager('child', $this->root);
        $tokens = (new ThemeTokenResolver($manager))->resolve('child', ['color' => ['text' => '#eeeeee']]);
        self::assertSame('#222222', $tokens['color']['primary']);
        self::assertSame('#eeeeee', $tokens['color']['text']);

        $settings = new ThemeSettingsSchema($manager);
        self::assertSame(['density' => 'comfortable'], $settings->defaults('child'));
        self::assertSame(['density' => 'compact'], $settings->validate('child', ['density' => 'compact']));

        $this->expectException(ValidationException::class);
        $settings->validate('child', ['density' => 'invalid']);
    }

    public function testDeclarativeComponentRendersThroughThemeOverride(): void
    {
        mkdir($this->root . '/default/templates/components', 0755, true);
        mkdir($this->root . '/child/templates/components', 0755, true);
        file_put_contents($this->root . '/default/templates/components/card.twig', 'Base {{ props.title }}');
        file_put_contents($this->root . '/child/templates/components/card.twig', 'Child {{ props.title }}');
        $engine = new TemplateEngine(new ThemeManager('child', $this->root));
        $registry = new ComponentRegistry($engine);
        $registry->registerTemplate(
            'card',
            'components/card',
            new ComponentContract(name: 'card', templateId: 'components/card')
        );

        self::assertSame('Child Contract', $registry->render('card', ['title' => 'Contract']));
    }

    public function testPackageValidatorRejectsPhpFiles(): void
    {
        file_put_contents($this->root . '/child/unsafe.php', '<?php');
        $this->expectException(\InvalidArgumentException::class);
        (new ThemePackageValidator())->validateDirectory($this->root . '/child');
    }

    public function testScaffolderCreatesScriptlessTwigTheme(): void
    {
        $scaffoldRoot = $this->root . '/scaffold';
        mkdir($scaffoldRoot, 0755, true);
        $path = (new ThemeScaffolder($scaffoldRoot))->scaffold('aurora', 'Aurora');

        self::assertFileExists($path . '/templates/errors/content-missing.twig');
        self::assertFileExists($path . '/tokens.json');
        self::assertFileDoesNotExist($path . '/src/AuroraProvider.php');
        self::assertSame('5.0', json_decode((string)file_get_contents($path . '/extension.json'), true)['theme']['apiVersion']);
    }

    public function testCompilerBuildsCssFromThemeTokens(): void
    {
        $dist = $this->root . '/dist';
        $manager = new ThemeManager('child', $this->root);
        $path = (new ThemeCompiler(null, $dist, $manager))->compileThemeCss('child');

        self::assertFileExists($path);
        $css = (string)file_get_contents($path);
        self::assertStringContainsString('--theme-color-primary:#222222', $css);
        self::assertStringContainsString('--theme-color-text:#ffffff', $css);
    }

    public function testTokenResolverRejectsCssInjection(): void
    {
        $resolver = new ThemeTokenResolver(new ThemeManager('child', $this->root));

        $this->expectException(\InvalidArgumentException::class);
        $resolver->cssVariables(['color' => ['primary' => '#fff;body{display:none}']]);
    }

    public function testSettingsSchemaNormalizesFormValues(): void
    {
        file_put_contents($this->root . '/child/theme.settings.schema.json', (string)json_encode([
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'fontScale' => ['type' => 'number', 'minimum' => 0.7, 'maximum' => 1.5, 'default' => 1.0],
                'animations' => ['type' => 'boolean', 'default' => true],
            ],
        ]));
        $settings = new ThemeSettingsSchema(new ThemeManager('child', $this->root));

        self::assertSame(['fontScale' => 1.25, 'animations' => false], $settings->validate('child', [
            'fontScale' => '1.25',
            'animations' => '0',
        ]));
    }

    public function testPluginOverridesMustMatchRegisteredPublicViews(): void
    {
        $extension = $this->root . '/extensions/demo';
        mkdir($extension . '/views/components', 0755, true);
        file_put_contents($extension . '/views/components/card.php', '<?php declare(strict_types=1);');
        file_put_contents($extension . '/extension.json', (string)json_encode([
            'id' => 'demo',
            'type' => 'plugin',
            'resources' => ['views' => [['path' => 'views']]],
        ]));
        mkdir($this->root . '/child/templates/plugins/demo/components', 0755, true);
        file_put_contents($this->root . '/child/templates/plugins/demo/components/card.twig', '{{ props.title }}');
        $contracts = new ThemeContractRegistry($this->root . '/default', [$this->root . '/extensions']);

        self::assertTrue($contracts->allows('plugins/demo/components/card'));
        self::assertFalse($contracts->allows('plugins/demo/private/missing'));
        self::assertSame('plugin', $contracts->get('plugins/demo/components/card')?->scope);
        (new ThemePackageValidator($contracts))->validateDirectory($this->root . '/child');
    }

    public function testSafeHtmlRendersTrustedMarkupWhilePlainStringsRemainEscaped(): void
    {
        mkdir($this->root . '/child/templates', 0755, true);
        file_put_contents(
            $this->root . '/child/templates/body.twig',
            '{{ content(trusted) }}|{{ safe_html(untrusted) }}'
        );

        $engine = new TemplateEngine(new ThemeManager('child', $this->root));
        $rendered = $engine->render('body', [
            'trusted' => \App\View\SafeHtml::fromTrusted('<strong>Trusted</strong>'),
            'untrusted' => '<script>alert(1)</script>',
        ]);

        self::assertSame('<strong>Trusted</strong>|&lt;script&gt;alert(1)&lt;/script&gt;', $rendered);
    }

    public function testMigrationDiagnosticsIdentifyLegacyManifestAndPhpTemplates(): void
    {
        $legacyDir = $this->root . '/legacy_theme';
        mkdir($legacyDir, 0755, true);
        file_put_contents($legacyDir . '/theme.json', '{}');
        file_put_contents($legacyDir . '/header.php', '<?php echo 1;');

        $diagnostics = (new ThemePackageValidator())->diagnoseMigration($legacyDir);
        self::assertNotEmpty($diagnostics);
        self::assertGreaterThanOrEqual(2, count($diagnostics));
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
