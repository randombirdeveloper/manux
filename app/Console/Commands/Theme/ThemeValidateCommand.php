<?php

declare(strict_types=1);

namespace App\Console\Commands\Theme;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Security\PathSanitizer;
use App\View\ThemeManager;

final class ThemeValidateCommand implements CommandInterface
{
    private Translator $translator;
    private ThemeManager $themeManager;

    public function __construct(?Translator $translator = null, ?ThemeManager $themeManager = null)
    {
        $this->translator = $translator ?? new Translator('en', 'en');
        $this->themeManager = $themeManager ?? new ThemeManager();
    }

    public function getName(): string
    {
        return 'theme:validate';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.theme_validate_desc');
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
            echo $this->translator->trans('cli.theme_validate_error', [
                'theme' => $themeSlug,
                'error' => $this->translator->trans('cli.theme_not_found', ['theme' => $themeSlug]),
            ]) . PHP_EOL;
            return 1;
        }

        $visited = [];
        $current = $themeSlug;
        while ($current !== null) {
            if (isset($visited[$current])) {
                echo $this->translator->trans('cli.theme_validate_error', [
                    'theme' => $themeSlug,
                    'error' => 'Circular inheritance detected: ' . implode(' -> ', array_keys($visited)) . ' -> ' . $current,
                ]) . PHP_EOL;
                return 1;
            }
            $visited[$current] = true;
            $parent = $this->themeManager->getParentTheme($current);
            if ($parent !== null && $this->themeManager->getThemeConfig($parent) === null) {
                echo $this->translator->trans('cli.theme_validate_error', [
                    'theme' => $themeSlug,
                    'error' => 'Parent theme not found: ' . $parent,
                ]) . PHP_EOL;
                return 1;
            }
            $current = $parent;
        }

        echo $this->translator->trans('cli.theme_validate_success', [
            'theme' => $themeSlug,
        ]) . PHP_EOL;

        return 0;
    }
}
