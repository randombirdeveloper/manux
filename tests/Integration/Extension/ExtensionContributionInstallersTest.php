<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use App\Adapters\Extension\AppTranslationInstaller;
use App\Adapters\Extension\AppViewInstaller;
use App\Adapters\Extension\AppEventInstaller;
use App\Adapters\Extension\AppAssetInstaller;
use App\Adapters\Extension\AppSlotInstaller;
use App\Core\Container;
use App\Core\I18n\TranslationSourceRegistry;
use App\Core\View\ViewRegistry;
use App\Events\Hook;
use App\View\SlotRegistry;
use App\View\Theme\StyleLoader;
use Framework\Contracts\Extension\AssetContribution;
use Framework\Contracts\Extension\TranslationContribution;
use Framework\Contracts\Extension\ViewContribution;
use PHPUnit\Framework\TestCase;

final class ExtensionContributionInstallersTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/extension_contributions_' . bin2hex(random_bytes(6));
        mkdir($this->directory . '/lang/en', 0755, true);
        mkdir($this->directory . '/views', 0755, true);
        file_put_contents($this->directory . '/lang/en/fixture.php', "<?php\n\ndeclare(strict_types=1);\n\nreturn ['title' => 'Fixture'];\n");
        file_put_contents($this->directory . '/views/index.php', '<h1>Fixture</h1>');
    }

    protected function tearDown(): void
    {
        Hook::clear();
        SlotRegistry::clear();
        unlink($this->directory . '/lang/en/fixture.php');
        unlink($this->directory . '/views/index.php');
        rmdir($this->directory . '/lang/en');
        rmdir($this->directory . '/lang');
        rmdir($this->directory . '/views');
        rmdir($this->directory);
    }

    public function testDeclarativeTranslationIsInstalledAndDetached(): void
    {
        $registry = new TranslationSourceRegistry();
        $installer = new AppTranslationInstaller($registry);
        $installer->install('fixture_extension', [
            new TranslationContribution('fixture_extension', '*', 'fixture', $this->directory . '/lang'),
        ]);

        self::assertSame('Fixture', $registry->getGroup('en', 'fixture')['title']);
        $installer->uninstall('fixture_extension');
        self::assertFalse($registry->hasGroup('en', 'fixture'));
    }

    public function testDeclarativeViewIsInstalledAndDetached(): void
    {
        $registry = new ViewRegistry();
        $installer = new AppViewInstaller($registry);
        $installer->install('fixture_extension', [
            new ViewContribution('fixture_extension', 'fixture', $this->directory . '/views'),
        ]);

        self::assertSame($this->directory . '/views', $registry->getSourceByNamespace('fixture')?->getDirectory());
        $installer->uninstall('fixture_extension');
        self::assertFalse($registry->hasNamespace('fixture'));
    }

    public function testDeclarativeEventIsInstalledAndDetached(): void
    {
        $calls = 0;
        $installer = new AppEventInstaller(new Container());
        $installer->install('fixture_extension', [
            'fixture.event' => ['listener' => static function () use (&$calls): void {
                $calls++;
            }],
        ]);

        Hook::doAction('fixture.event');
        self::assertSame(1, $calls);
        $installer->uninstall('fixture_extension');
        Hook::doAction('fixture.event');
        self::assertSame(1, $calls);
    }

    public function testDeclarativeSlotIsInstalledAndDetached(): void
    {
        $installer = new AppSlotInstaller();
        $installer->install('fixture_extension', [
            'sidebar_top' => ['handler' => static fn (): string => 'fixture'],
        ]);

        self::assertSame('fixture', SlotRegistry::render('sidebar_top'));
        $installer->uninstall('fixture_extension');
        self::assertSame('', SlotRegistry::render('sidebar_top'));
    }

    public function testDeclarativeAssetIsInstalledAndDetached(): void
    {
        $loader = new StyleLoader();
        $installer = new AppAssetInstaller($loader);
        $installer->install('fixture_extension', [
            new AssetContribution('fixture_extension', 'fixture.style', 'style', '/assets/fixture.css', 'global'),
        ]);

        self::assertArrayHasKey('fixture.style', $loader->getRegistry());
        self::assertTrue($loader->hasStyle('fixture.style'));
        $installer->uninstall('fixture_extension');
        self::assertArrayNotHasKey('fixture.style', $loader->getRegistry());
    }
}
