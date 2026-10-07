<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\ProviderFactoryInterface;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;

final class AppProviderFactory implements ProviderFactoryInterface
{
    public function create(string $providerClass, ContainerInterface $container): ExtensionProviderInterface
    {
        if ($container->has($providerClass)) {
            $service = $container->get($providerClass);
            if ($service instanceof ExtensionProviderInterface) {
                return $service;
            }
        }

        if (!class_exists($providerClass)) {
            throw new InvalidArgumentException("Provider class not found: {$providerClass}");
        }

        $instance = new $providerClass();
        if (!$instance instanceof ExtensionProviderInterface) {
            throw new InvalidArgumentException("Class {$providerClass} does not implement ExtensionProviderInterface");
        }

        return $instance;
    }

    public function supports(string $providerClass): bool
    {
        return class_exists($providerClass) && is_subclass_of($providerClass, ExtensionProviderInterface::class);
    }
}
