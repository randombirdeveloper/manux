<?php

declare(strict_types=1);

namespace App\Console\Commands\Theme;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Security\PathSanitizer;
use App\View\Theme\ThemeCompiler;
use App\View\Theme\ThemePreviewToken;
use App\View\ThemeManager;

final class ThemeDevCommand implements CommandInterface
{
    private Translator $translator;
    private ThemeCompiler $compiler;
    private ThemePreviewToken $previewToken;

    public function __construct(
        ?Translator $translator = null,
        ?ThemeCompiler $compiler = null,
        ?ThemePreviewToken $previewToken = null
    ) {
        $this->translator = $translator ?? new Translator('en', 'en');
        $this->compiler = $compiler ?? new ThemeCompiler();
        $this->previewToken = $previewToken ?? new ThemePreviewToken();
    }

    public function getName(): string
    {
        return 'theme:dev';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.theme_dev_desc');
    }

    public function execute(array $args): int
    {
        $slug = PathSanitizer::sanitizeFilename((string)($args[0] ?? ''));
        $manager = new ThemeManager();
        $directory = $manager->resolveThemeDirectory($slug);
        if ($slug === '' || $directory === null) {
            echo $this->translator->trans('cli.theme_not_found', ['theme' => $slug]) . PHP_EOL;
            return 1;
        }

        $validationStatus = (new ThemeValidateCommand($this->translator))->execute([$slug]);
        if ($validationStatus !== 0) {
            return $validationStatus;
        }

        $this->compiler->compileThemeCss($slug);
        $token = $this->previewToken->sign($slug);
        $previewUrl = '/?theme_preview=' . rawurlencode($token);

        echo $this->translator->trans('cli.theme_dev_ready', [
            'theme' => $slug,
            'url' => $previewUrl,
        ]) . PHP_EOL;

        return 0;
    }
}
