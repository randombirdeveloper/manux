<?php

declare(strict_types=1);

namespace App\Core\Features;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\MiddlewareContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RouteContributorInterface;
use Framework\Contracts\Extension\RuntimeContext;
use Framework\Contracts\Extension\TranslationContributorInterface;
use Framework\Contracts\Extension\ViewContributorInterface;

interface FeatureProviderInterface extends
    ExtensionProviderInterface,
    RouteContributorInterface,
    TranslationContributorInterface,
    MiddlewareContributorInterface,
    ViewContributorInterface
{
    public function register(RegistrationContext $context): void;

    public function boot(RuntimeContext $context): void;

    public function routes(): iterable;

    public function translations(): iterable;

    public function middlewares(): iterable;

    public function views(): iterable;
}
