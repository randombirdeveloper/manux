<?php

declare(strict_types=1);

namespace App\Plugins\VersusPlugin;

use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Database\Connection;
use App\Plugins\VersusPlugin\Infrastructure\Persistence\DatabaseVersusMatchRepository;
use App\Plugins\VersusPlugin\Repositories\VersusMatchRepositoryInterface;
use App\Plugins\VersusPlugin\Services\VersusMatchService;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class VersusPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\VersusPlugin\Migrations\CreateVersusMatchesTable::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('versus', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(VersusMatchRepositoryInterface::class, function (Container $c): VersusMatchRepositoryInterface {
            $conn = $c->has(Connection::class) ? $c->get(Connection::class) : (Connection::getSharedInstance() ?? new Connection());
            return new DatabaseVersusMatchRepository($conn->getPdo());
        });

        $context->singleton(VersusMatchService::class, function (Container $c): VersusMatchService {
            $repo = $c->get(VersusMatchRepositoryInterface::class);
            return new VersusMatchService($repo);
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
            $file = \App\Core\Path::plugin('VersusPlugin', "Resources/lang/{$locale}/plugins.php");
            if (file_exists($file)) {
                $sources[] = new TranslationSource('versus', $locale, 'plugins', [], $file);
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
        VersusPlugin::setAttached(true);
        \App\Plugins\Registry\ContentBlockRegistry::getInstance()->registerBlock('versus', new \App\Plugins\VersusPlugin\Services\VersusContentBlockContributor(), 'versus');
    }
}
