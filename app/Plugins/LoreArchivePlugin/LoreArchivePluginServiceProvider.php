<?php

declare(strict_types=1);

namespace App\Plugins\LoreArchivePlugin;

use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Database\Connection;
use App\Plugins\LoreArchivePlugin\Infrastructure\Persistence\DatabaseLoreEntryRepository;
use App\Plugins\LoreArchivePlugin\Repositories\LoreEntryRepositoryInterface;
use App\Plugins\LoreArchivePlugin\Services\LoreArchiveService;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class LoreArchivePluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\LoreArchivePlugin\Migrations\CreateLoreEntriesTable::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('lore_archive', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(LoreEntryRepositoryInterface::class, function (Container $c): LoreEntryRepositoryInterface {
            $conn = $c->has(Connection::class) ? $c->get(Connection::class) : new Connection();
            return new DatabaseLoreEntryRepository($conn);
        });

        $context->singleton(LoreArchiveService::class, function (Container $c): LoreArchiveService {
            $repo = $c->get(LoreEntryRepositoryInterface::class);
            return new LoreArchiveService($repo);
        });
    }

    public function routes(): array
    {
        return [];
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $file = \App\Core\Path::plugin('LoreArchivePlugin', "Resources/lang/{$locale}/plugins.php");
            if (file_exists($file)) {
                $sources[] = new TranslationSource('lore_archive', $locale, 'plugins', [], $file);
            }
        }
        return $sources;
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        return [];
    }

    public function boot(RuntimeContext $context): void
    {
        LoreArchivePlugin::setAttached(true);
        $contributor = new \App\Plugins\LoreArchivePlugin\Services\LoreArchiveContentBlockContributor();
        \App\Plugins\Registry\ContentBlockRegistry::getInstance()->registerBlock('lore', $contributor, 'lore_archive');
        \App\Plugins\Registry\ContentBlockRegistry::getInstance()->registerBlock('theory', $contributor, 'lore_archive');
    }
}
