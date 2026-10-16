<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Core\I18n\TranslationSource;
use App\Core\I18n\TranslationSourceRegistry;
use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\Extension\TranslationContribution;

final class AppTranslationInstaller implements ContributionInstallerInterface
{
    public function __construct(private readonly TranslationSourceRegistry $registry)
    {
    }

    public function install(string $extensionId, array $contributions): void
    {
        foreach ($contributions as $contribution) {
            if ($contribution instanceof TranslationSource) {
                $this->registry->registerSource($contribution);
                continue;
            }
            if ($contribution instanceof TranslationContribution) {
                $this->registerContribution($extensionId, $contribution);
            }
        }
    }

    public function uninstall(string $extensionId): void
    {
        $this->registry->unregisterFeature($extensionId);
    }

    private function registerContribution(string $extensionId, TranslationContribution $contribution): void
    {
        $locales = $contribution->getLocale() === '*'
            ? $this->discoverLocales($contribution->getPath())
            : [$contribution->getLocale()];

        foreach ($locales as $locale) {
            $directory = rtrim($contribution->getPath(), '/\\') . DIRECTORY_SEPARATOR . $locale;
            foreach (glob($directory . DIRECTORY_SEPARATOR . '*.php') ?: [] as $file) {
                $group = pathinfo($file, PATHINFO_FILENAME);
                $this->registry->registerSource(new TranslationSource($extensionId, $locale, $group, [], $file));
            }
        }
    }

    private function discoverLocales(string $directory): array
    {
        $locales = [];
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..' && is_dir($directory . DIRECTORY_SEPARATOR . $entry)) {
                $locales[] = $entry;
            }
        }
        sort($locales);
        return $locales;
    }
}
