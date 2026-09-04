<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class ThemeEngineTest extends TestCase
{
    private Connection $connection;

    public function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
    }

    public function testThemeManagerGetAvailableThemes(): void
    {
        $manager = new ThemeManager('default');
        $themes = $manager->getAvailableThemes();

        $this->assertTrue(!empty($themes));
        $this->assertTrue($themes[0]['slug'] === 'default');
        $this->assertTrue($themes[0]['is_active'] === true);

        $config = $manager->getThemeConfig('default');
        $this->assertTrue($config !== null);
        $this->assertTrue(isset($config['supports']));
    }

    public function testThemeCustomizerSaveAndGenerateCss(): void
    {
        $customizer = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($this->connection));
        $customizer->resetCustomizations('default');

        $customizer->saveCustomization('default', 'colors', 'primary', '#ff0000');
        $customizer->saveCustomization('default', 'typography', 'font_base', 'Roboto');

        $css = $customizer->generateCustomCss('default');

        $this->assertTrue(str_contains($css, '--color-primary: #ff0000;'));
        $this->assertTrue(str_contains($css, '--font-font_base: Roboto;'));

        $customizer->resetCustomizations('default');
        $cssAfterReset = $customizer->generateCustomCss('default');
        $this->assertTrue(empty($cssAfterReset));
    }
}
