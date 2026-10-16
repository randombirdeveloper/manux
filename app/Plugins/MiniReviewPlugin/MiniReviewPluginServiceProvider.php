<?php

declare(strict_types=1);

namespace App\Plugins\MiniReviewPlugin;

use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Database\Connection;
use App\Plugins\MiniReviewPlugin\Infrastructure\Persistence\DatabaseMiniReviewRepository;
use App\Plugins\MiniReviewPlugin\Repositories\MiniReviewRepositoryInterface;
use App\Plugins\MiniReviewPlugin\Services\MiniReviewService;
use App\Plugins\Ports\UserProgressPort;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class MiniReviewPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\MiniReviewPlugin\Migrations\CreateMiniReviewsTable::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('minireview', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(MiniReviewRepositoryInterface::class, function (Container $c): MiniReviewRepositoryInterface {
            $conn = $c->has(Connection::class) ? $c->get(Connection::class) : (Connection::getSharedInstance() ?? new Connection());
            return new DatabaseMiniReviewRepository($conn->getPdo());
        });

        $context->singleton(MiniReviewService::class, function (Container $c): MiniReviewService {
            $repo = $c->get(MiniReviewRepositoryInterface::class);
            $progress = $c->has(UserProgressPort::class) ? $c->get(UserProgressPort::class) : null;
            return new MiniReviewService($repo, $progress);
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
            $file = \App\Core\Path::plugin('MiniReviewPlugin', "Resources/lang/{$locale}/plugins.php");
            if (file_exists($file)) {
                $sources[] = new TranslationSource('minireview', $locale, 'plugins', [], $file);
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
        MiniReviewPlugin::setAttached(true);
        $contributor = new \App\Plugins\MiniReviewPlugin\Services\MiniReviewContentBlockContributor();
        \App\Plugins\Registry\ContentBlockRegistry::getInstance()->registerBlock('minireview', $contributor, 'minireview');
        \App\Plugins\Registry\ContentBlockRegistry::getInstance()->registerBlock('review', $contributor, 'minireview');
    }
}
