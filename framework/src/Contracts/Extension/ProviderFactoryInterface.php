<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

use Psr\Container\ContainerInterface;

interface ProviderFactoryInterface
{
    public function create(string $providerClass, ContainerInterface $container): ExtensionProviderInterface;

    public function supports(string $providerClass): bool;
}
