<?php

declare(strict_types=1);

namespace Tests\Unit;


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
        $this->connection = new Connection();
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
    }

    public function testThemeManagerGetAvailableThemes(): void
    {
        $manager = new ThemeManager('default');
        $themes = $manager->getAvailableThemes();

        assert(!empty($themes));
        assert($themes[0]['slug'] === 'default');
        assert($themes[0]['is_active'] === true);

        $config = $manager->getThemeConfig('default');
        assert($config !== null);
        assert(isset($config['supports']));
    }

    public function testThemeCustomizerSaveAndGenerateCss(): void
    {
        $customizer = new ThemeCustomizer($this->connection);
        $customizer->resetCustomizations('default');

        $customizer->saveCustomization('default', 'colors', 'primary', '#ff0000');
        $customizer->saveCustomization('default', 'typography', 'font_base', 'Roboto');

        $css = $customizer->generateCustomCss('default');

        assert(str_contains($css, '--color-primary: #ff0000;'));
        assert(str_contains($css, '--font-font_base: Roboto;'));

        $customizer->resetCustomizations('default');
        $cssAfterReset = $customizer->generateCustomCss('default');
        assert(empty($cssAfterReset));
    }
}
