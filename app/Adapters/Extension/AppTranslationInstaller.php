<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Core\I18n\TranslationSource;
use App\Core\I18n\TranslationSourceRegistry;
use App\Core\I18n\UniversalCatalog;
use App\Core\I18n\UniversalCatalogInterface;
use App\Core\I18n\UniversalSource;
use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\Extension\TranslationContribution;

final class AppTranslationInstaller implements ContributionInstallerInterface
{
    private readonly TranslationSourceRegistry $registry;
    private readonly UniversalCatalogInterface $universalCatalog;

    public function __construct(
        ?TranslationSourceRegistry $registry = null,
        ?UniversalCatalogInterface $universalCatalog = null
    ) {
        $this->registry = $registry ?? TranslationSourceRegistry::getDefaultInstance();
        $this->universalCatalog = $universalCatalog ?? UniversalCatalog::getDefaultInstance();
    }

    public function install(string $extensionId, array $contributions): void
    {
        foreach ($contributions as $contribution) {
            if ($contribution instanceof TranslationSource) {
                $this->registry->registerSource($contribution);
                continue;
            }
            if ($contribution instanceof UniversalSource) {
                $this->universalCatalog->registerSource($contribution);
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
        $this->universalCatalog->unregisterFeature($extensionId);
    }

    private function registerContribution(string $extensionId, TranslationContribution $contribution): void
    {
        $locales = $contribution->getLocale() === '*'
            ? $this->discoverLocales($contribution->getPath())
            : [$contribution->getLocale()];

        foreach ($locales as $locale) {
            $directory = rtrim($contribution->getPath(), '/\\') . DIRECTORY_SEPARATOR . $locale;
            $files = array_merge(
                glob($directory . DIRECTORY_SEPARATOR . '*.php') ?: [],
                glob($directory . DIRECTORY_SEPARATOR . '*.json') ?: []
            );
            sort($files);
            foreach ($files as $file) {
                $group = pathinfo($file, PATHINFO_FILENAME);
                if ($locale === 'universal') {
                    $this->universalCatalog->registerSource(new UniversalSource($extensionId, $group, [], $file));
                    continue;
                }
                $this->registry->registerSource(new TranslationSource($extensionId, $locale, $group, [], $file));
            }
        }
    }

    private function discoverLocales(string $directory): array
    {
        if (!is_dir($directory)) {
            return [];
        }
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
