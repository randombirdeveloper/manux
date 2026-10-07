<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\ThemeMarketplaceProviderInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Core\Container;
use App\Core\ServiceProvider;
use App\I18n\DateTimeFormatterInterface;
use App\I18n\IntlDateTimeFormatterAdapter;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use App\View\Components\ComponentRegistry;
use App\View\Theme\ThemeMarketplaceClient;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class PresentationServiceProvider extends ServiceProvider implements ExtensionProviderInterface
{
    public function register(?RegistrationContext $context = null): void
    {
        if ($context instanceof Container) {
            $this->container = $context;
        }

        $this->container->singleton(ComponentRegistry::class, function () {
            return ComponentRegistry::getInstance();
        });

        $this->container->singleton(ThemeMarketplaceProviderInterface::class, function () {
            return new ThemeMarketplaceClient(null, $this->container->get(HttpClientInterface::class));
        });

        $this->container->singleton(DateTimeFormatterInterface::class, function () {
            $repo = $this->container->has(LocalizationPolicyRepositoryInterface::class)
                ? $this->container->get(LocalizationPolicyRepositoryInterface::class)
                : null;
            return new IntlDateTimeFormatterAdapter($repo);
        });
    }

    public function boot(?RuntimeContext $context = null): void
    {
    }
}
