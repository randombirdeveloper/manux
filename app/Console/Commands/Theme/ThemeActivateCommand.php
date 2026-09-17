<?php

declare(strict_types=1);

namespace App\Console\Commands\Theme;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Security\PathSanitizer;
use App\Settings\SettingsSchemaManager;
use App\View\ThemeManager;

final class ThemeActivateCommand implements CommandInterface
{
    private Translator $translator;
    private ThemeManager $themeManager;
    private ?SettingsSchemaManager $settingsManager;

    public function __construct(
        ?Translator $translator = null,
        ?ThemeManager $themeManager = null,
        ?SettingsSchemaManager $settingsManager = null
    ) {
        $this->translator = $translator ?? new Translator('en', 'en');
        $this->themeManager = $themeManager ?? new ThemeManager();
        $this->settingsManager = $settingsManager;
    }

    public function getName(): string
    {
        return 'theme:activate';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.theme_activate_desc');
    }

    public function execute(array $args): int
    {
        $themeSlug = isset($args[0]) ? PathSanitizer::sanitizeFilename((string)$args[0]) : '';
        if ($themeSlug === '') {
            echo $this->translator->trans('cli.error_line', [
                'message' => $this->translator->trans('cli.theme_not_found', ['theme' => '']),
            ]) . PHP_EOL;
            return 1;
        }

        $config = $this->themeManager->getThemeConfig($themeSlug);
        if ($config === null) {
            echo $this->translator->trans('cli.error_line', [
                'message' => $this->translator->trans('cli.theme_not_found', ['theme' => $themeSlug]),
            ]) . PHP_EOL;
            return 1;
        }

        if ($this->settingsManager !== null) {
            $this->settingsManager->set('active_theme', $themeSlug);
        }
        $this->themeManager->setActiveTheme($themeSlug);

        echo $this->translator->trans('cli.theme_activate_success', [
            'theme' => $themeSlug,
        ]) . PHP_EOL;

        return 0;
    }
}
