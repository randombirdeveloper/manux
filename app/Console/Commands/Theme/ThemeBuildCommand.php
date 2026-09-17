<?php

declare(strict_types=1);

namespace App\Console\Commands\Theme;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Security\PathSanitizer;
use App\View\Theme\ThemeCompiler;

final class ThemeBuildCommand implements CommandInterface
{
    private Translator $translator;
    private ThemeCompiler $compiler;

    public function __construct(?Translator $translator = null, ?ThemeCompiler $compiler = null)
    {
        $this->translator = $translator ?? new Translator('en', 'en');
        $this->compiler = $compiler ?? new ThemeCompiler();
    }

    public function getName(): string
    {
        return 'theme:build';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.theme_build_desc');
    }

    public function execute(array $args): int
    {
        $themeSlug = isset($args[0]) ? PathSanitizer::sanitizeFilename((string)$args[0]) : 'default';
        $this->compiler->compileThemeCss($themeSlug);

        echo $this->translator->trans('cli.theme_build_success', [
            'theme' => $themeSlug,
        ]) . PHP_EOL;

        return 0;
    }
}
