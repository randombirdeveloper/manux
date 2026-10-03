<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin;

use App\Application\Contracts\HttpClientInterface;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Database\Connection;
use App\Plugins\EpisodeDiscussionPlugin\ReleaseSources\AniListAiringSource;
use App\Plugins\EpisodeDiscussionPlugin\Infrastructure\Persistence\DatabaseEpisodeReleaseRepository;
use App\Plugins\EpisodeDiscussionPlugin\Repositories\EpisodeReleaseRepositoryInterface;
use App\Plugins\EpisodeDiscussionPlugin\Services\EpisodeDiscussionAutomationService;
use App\Settings\SettingsSchemaManager;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class EpisodeDiscussionPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\EpisodeDiscussionPlugin\Migrations\CreateEpisodeReleasesTable::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('episode-discussion', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(EpisodeReleaseRepositoryInterface::class, function (Container $c): EpisodeReleaseRepositoryInterface {
            $conn = $c->has(Connection::class) ? $c->get(Connection::class) : new Connection();
            return new DatabaseEpisodeReleaseRepository($conn->getPdo());
        });

        $context->singleton(AniListAiringSource::class, function (Container $c): AniListAiringSource {
            $http = $c->has(HttpClientInterface::class) ? $c->get(HttpClientInterface::class) : null;
            $logger = $c->has(\Psr\Log\LoggerInterface::class) ? $c->get(\Psr\Log\LoggerInterface::class) : null;
            return new AniListAiringSource($http, $logger);
        });

        $context->singleton(EpisodeDiscussionAutomationService::class, function (Container $c): EpisodeDiscussionAutomationService {
            $repo = $c->get(EpisodeReleaseRepositoryInterface::class);
            $handler = $c->has(CreateThreadHandler::class) ? $c->get(CreateThreadHandler::class) : null;
            $settings = $c->has(SettingsSchemaManager::class) ? $c->get(SettingsSchemaManager::class) : null;
            $logger = $c->has(\Psr\Log\LoggerInterface::class) ? $c->get(\Psr\Log\LoggerInterface::class) : null;

            $service = new EpisodeDiscussionAutomationService($repo, $handler, $settings, $logger);
            if ($c->has(AniListAiringSource::class)) {
                $service->addSource($c->get(AniListAiringSource::class));
            }

            return $service;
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
            $file = \App\Core\Path::plugin('EpisodeDiscussionPlugin', "Resources/lang/{$locale}/plugins.php");
            if (file_exists($file)) {
                $sources[] = new TranslationSource('episode-discussion', $locale, 'plugins', [], $file);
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
    }
}
