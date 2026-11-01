<?php

declare(strict_types=1);

namespace App\Plugins\KnowledgeBasePlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Repositories\KnowledgeBaseRepositoryInterface;
use App\Infrastructure\Persistence\DatabaseKnowledgeBaseRepository;

final class KnowledgeBasePluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('knowledge_base', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(KnowledgeBaseRepositoryInterface::class, function () use ($context) {
            return new DatabaseKnowledgeBaseRepository($context->get(EntityStoreInterface::class));
        });
    }

    public function routes(): array
    {
        return [];
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'knowledge_base',
            \App\Core\Path::plugin('KnowledgeBasePlugin', 'Resources/lang')
        );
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
