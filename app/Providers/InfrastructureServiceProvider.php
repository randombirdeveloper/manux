<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\AiModeratorInterface;
use App\Application\Contracts\AnnouncementRepositoryInterface;
use App\Application\Contracts\ChatbotNotifierInterface;
use App\Application\Contracts\DiffRendererInterface;
use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\EditorMediaServiceInterface;
use App\Application\Contracts\EmbedProviderRegistryInterface;
use App\Application\Contracts\FirewallManagerInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Application\Contracts\MaintenanceManagerInterface;
use App\Application\Contracts\MediaManagerInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Application\Contracts\RemoteImageImporterInterface;
use App\Application\Contracts\RichContentRendererInterface;
use App\Application\Contracts\RichEditorManagerInterface;
use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Application\Contracts\SystemMetricsProviderInterface;
use App\Application\Contracts\ThemeSelectionRepositoryInterface;
use App\Application\Contracts\WebPushManagerInterface;
use App\Core\Config;
use App\Core\Container;
use App\Core\ServiceProvider;
use App\Database\PdoConnectionFactory;
use App\Infrastructure\Http\CurlHttpClient;
use App\Infrastructure\Services\DefaultAiModerator;
use App\Infrastructure\Services\DefaultAnnouncementRepository;
use App\Infrastructure\Services\DefaultChatbotNotifier;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use App\Infrastructure\Services\DefaultFirewallManager;
use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Infrastructure\Services\DefaultMediaManager;
use App\Infrastructure\Services\DefaultRealtimeStreamProvider;
use App\Infrastructure\Services\DefaultRichEditorManager;
use App\Infrastructure\Services\DefaultSimilarTopicFinder;
use App\Infrastructure\Services\DefaultSpotlightSearchProvider;
use App\Infrastructure\Services\DefaultSystemMetricsProvider;
use App\Infrastructure\Services\DefaultWebPushManager;
use App\Infrastructure\Services\DiffRenderer;
use App\Infrastructure\Services\Embed\EmbedProviderRegistry;
use App\Infrastructure\Services\Markdown\RichContentRenderer;
use App\Infrastructure\Services\Media\EditorMediaService;
use App\Infrastructure\Services\Media\RemoteImageImporter;
use App\Storage\FilesystemInterface;
use App\Storage\LocalDriver;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class InfrastructureServiceProvider extends ServiceProvider implements ExtensionProviderInterface
{
    public function register(?RegistrationContext $context = null): void
    {
        if ($context instanceof Container) {
            $this->container = $context;
        }

        $this->container->singleton(HttpClientInterface::class, CurlHttpClient::class);

        $this->container->singleton(\App\Application\Contracts\CaptchaProviderInterface::class, function (Container $c) {
            $driver = strtolower(trim((string)($_ENV['CAPTCHA_DRIVER'] ?? 'native')));
            $secret = trim((string)($_ENV['HCAPTCHA_SECRET'] ?? ''));
            $verifyUrl = trim((string)($_ENV['HCAPTCHA_VERIFY_URL'] ?? 'https://hcaptcha.com/siteverify'));

            if ($driver !== 'native' && $secret !== '') {
                return new \App\Security\CaptchaVerifier($secret, $verifyUrl, $c->get(HttpClientInterface::class));
            }

            return \App\Security\CaptchaVerifier::createNative();
        });

        $this->container->singleton(FilesystemInterface::class, function () {
            $config = (array)Config::get('filesystems', []);
            $disks = is_array($config['disks'] ?? null) ? $config['disks'] : [];
            $local = is_array($disks['local'] ?? null) ? $disks['local'] : [];
            return new LocalDriver(is_string($local['root'] ?? null) ? $local['root'] : null);
        });

        $this->container->singleton(DiffRendererInterface::class, DiffRenderer::class);
        $this->container->singleton(EmbedProviderRegistryInterface::class, EmbedProviderRegistry::class);
        $this->container->singleton(RichContentRendererInterface::class, RichContentRenderer::class);
        $this->container->singleton(RemoteImageImporterInterface::class, RemoteImageImporter::class);
        $this->container->singleton(EditorMediaServiceInterface::class, EditorMediaService::class);
        $this->container->singleton(RichEditorManagerInterface::class, DefaultRichEditorManager::class);
        $this->container->singleton(DirectMessageManagerInterface::class, DefaultDirectMessageManager::class);
        $this->container->singleton(FirewallManagerInterface::class, DefaultFirewallManager::class);
        $this->container->singleton(MaintenanceManagerInterface::class, DefaultMaintenanceManager::class);
        $this->container?->singleton(\App\Http\Middlewares\MaintenanceMiddleware::class, function (Container $c) {
            return new \App\Http\Middlewares\MaintenanceMiddleware(
                $c->get(MaintenanceManagerInterface::class)
            );
        });
        $this->container?->singleton(\App\Http\Middlewares\DemoModeMiddleware::class, function (Container $c) {
            return new \App\Http\Middlewares\DemoModeMiddleware(
                $c->has(\App\Settings\SettingsSchemaManager::class)
                    ? $c->get(\App\Settings\SettingsSchemaManager::class)
                    : new \App\Settings\SettingsSchemaManager()
            );
        });
        $this->container->singleton(MediaManagerInterface::class, DefaultMediaManager::class);
        $this->container->singleton(AnnouncementRepositoryInterface::class, DefaultAnnouncementRepository::class);
        $this->container->singleton(SpotlightSearchProviderInterface::class, DefaultSpotlightSearchProvider::class);
        $this->container->singleton(AiModeratorInterface::class, DefaultAiModerator::class);
        $this->container->singleton(SimilarTopicFinderInterface::class, DefaultSimilarTopicFinder::class);
        $this->container->singleton(ChatbotNotifierInterface::class, DefaultChatbotNotifier::class);
        $this->container->singleton(WebPushManagerInterface::class, DefaultWebPushManager::class);
        $this->container->singleton(RealtimeStreamProviderInterface::class, DefaultRealtimeStreamProvider::class);
        $this->container->singleton(SystemMetricsProviderInterface::class, DefaultSystemMetricsProvider::class);
        $this->container->singleton(ThemeSelectionRepositoryInterface::class, function (Container $container) {
            $connection = $container->get(\App\Database\Connection::class);
            return new \App\Infrastructure\Persistence\DatabaseExtensionSelectionRepository($connection->getPdo());
        });

        if (!$this->container->hasBindingOrInstance(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class)) {
            $this->container->singleton(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class, function (Container $c) {
                if ($c->has(\PDO::class)) {
                    $pdo = $c->get(\PDO::class);
                    if ($pdo instanceof \PDO) {
                        return new \Framework\Adapter\State\DatabaseExtensionStateStore($pdo);
                    }
                }
                if ($c->has(\App\Database\Connection::class)) {
                    $conn = $c->get(\App\Database\Connection::class);
                    if ($conn instanceof \App\Database\Connection) {
                        $pdo = $conn->getPdo();
                        if ($pdo instanceof \PDO) {
                            return new \Framework\Adapter\State\DatabaseExtensionStateStore($pdo);
                        }
                    }
                }
                return new \Framework\Adapter\State\InMemoryExtensionStateStore();
            });
        }

        if (!$this->container->hasBindingOrInstance(\Framework\Contracts\Extension\ExtensionStateStoreInterface::class)) {
            $this->container->singleton(\Framework\Contracts\Extension\ExtensionStateStoreInterface::class, function (Container $c) {
                return $c->get(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class);
            });
        }

        $this->container->singleton(\App\Application\Contracts\Extension\ExtensionCompatibilityResolverInterface::class, \App\Services\Extension\ExtensionCompatibilityResolver::class);
        $this->container->singleton(\App\Application\Contracts\Extension\ExtensionUpdateOrchestratorInterface::class, \App\Services\Extension\ExtensionUpdateOrchestrator::class);
        $this->container->singleton(\App\Application\Contracts\Extension\ExtensionOperationRepositoryInterface::class, function (Container $c) {
            if ($c->has(\PDO::class)) {
                $pdo = $c->get(\PDO::class);
                if ($pdo instanceof \PDO) {
                    return new \App\Infrastructure\Persistence\DatabaseExtensionOperationRepository($pdo);
                }
            }
            if ($c->has(\App\Database\Connection::class)) {
                $conn = $c->get(\App\Database\Connection::class);
                if ($conn instanceof \App\Database\Connection) {
                    $pdo = $conn->getPdo();
                    if ($pdo instanceof \PDO) {
                        return new \App\Infrastructure\Persistence\DatabaseExtensionOperationRepository($pdo);
                    }
                }
            }
            return new \App\Infrastructure\Persistence\DatabaseExtensionOperationRepository(PdoConnectionFactory::createFallbackMemoryPdo());
        });
        $this->container->singleton(\App\Application\Contracts\Extension\ExtensionTrustStoreInterface::class, function (Container $c) {
            $pdo = null;
            if ($c->has(\PDO::class)) {
                $resolvedPdo = $c->get(\PDO::class);
                if ($resolvedPdo instanceof \PDO) {
                    $pdo = $resolvedPdo;
                }
            } elseif ($c->has(\App\Database\Connection::class)) {
                $conn = $c->get(\App\Database\Connection::class);
                if ($conn instanceof \App\Database\Connection) {
                    $pdo = $conn->getPdo();
                }
            }
            return new \App\Infrastructure\Persistence\DatabaseExtensionTrustStore($pdo instanceof \PDO ? $pdo : null);
        });
        $this->container->singleton(\App\Application\Contracts\Extension\MarketplaceCatalogClientInterface::class, \App\Services\Extension\MarketplaceCatalogClient::class);
    }

    public function boot(?RuntimeContext $context = null): void
    {
    }
}
