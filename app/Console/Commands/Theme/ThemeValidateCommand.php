<?php

declare(strict_types=1);

namespace App\Console\Commands\Theme;

use App\Adapters\Template\TwigTemplateAdapter;
use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Security\PathSanitizer;
use App\View\Theme\ThemeContractRegistry;
use App\View\Theme\ThemeManifest;
use App\View\Theme\ThemePackageValidator;
use App\View\Theme\ThemeSettingsSchema;
use App\View\Theme\ThemeTokenResolver;
use App\View\ThemeManager;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Twig\Source;

final class ThemeValidateCommand implements CommandInterface
{
    public function __construct(private readonly Translator $translator)
    {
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
        $slug = PathSanitizer::sanitizeFilename((string)($args[0] ?? ''));
        $manager = new ThemeManager();
        $directory = $manager->resolveThemeDirectory($slug);
        if ($slug === '' || $directory === null) {
            echo $this->translator->trans('cli.theme_not_found', ['theme' => $slug]) . PHP_EOL;
            return 1;
        }

        try {
            $manifest = ThemeManifest::fromDirectory($directory);
            if ($manifest->slug === ThemeManifest::BASE_SLUG) {
                $this->assertBaseResources($manifest);
            } else {
                $contracts = new ThemeContractRegistry(\App\Core\Path::themes(ThemeManifest::BASE_SLUG));
                (new ThemePackageValidator($contracts))->validateDirectory($directory);
            }
            $this->validateTwig($manifest);
        } catch (\Throwable $exception) {
            echo $this->translator->trans('cli.theme_validate_error', [
                'theme' => $slug,
                'error' => $exception->getMessage(),
            ]) . PHP_EOL;
            foreach ((new ThemePackageValidator())->diagnoseMigration($directory) as $diagnostic) {
                if ($diagnostic !== $exception->getMessage()) {
                    echo ' - ' . $diagnostic . PHP_EOL;
                }
            }
            return 1;
        }

        echo $this->translator->trans('cli.theme_validate_success', ['theme' => $slug]) . PHP_EOL;
        return 0;
    }

    private function assertBaseResources(ThemeManifest $manifest): void
    {
        $tokens = $manifest->basePath . DIRECTORY_SEPARATOR . $manifest->tokensPath;
        $tokenData = is_file($tokens) ? json_decode((string)file_get_contents($tokens), true) : null;
        if (!is_array($tokenData)) {
            throw new \RuntimeException(__('theme.v5.tokens_invalid'));
        }
        (new ThemeTokenResolver(new ThemeManager()))->assertValid($tokenData);
        if ($manifest->settingsSchemaPath !== null) {
            $schema = $manifest->basePath . DIRECTORY_SEPARATOR . $manifest->settingsSchemaPath;
            $schemaData = is_file($schema) ? json_decode((string)file_get_contents($schema), true) : null;
            if (!is_array($schemaData)) {
                throw new \RuntimeException(__('theme.v5.settings_schema_invalid'));
            }
            ThemeSettingsSchema::assertSchema($schemaData);
        }
    }

    private function validateTwig(ThemeManifest $manifest): void
    {
        $directory = $manifest->templateDirectory();
        if (!is_dir($directory)) {
            return;
        }
        $twig = (new TwigTemplateAdapter())->getTwig();
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'twig') {
                continue;
            }
            $source = new Source((string)file_get_contents($file->getPathname()), $file->getPathname());
            $twig->parse($twig->tokenize($source));
        }
    }
}
