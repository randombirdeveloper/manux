<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\ProviderFactoryInterface;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;

final class NativeProviderFactory implements ProviderFactoryInterface
{
    private const ERROR_NOT_SUPPORTED = 'Provider class does not implement ExtensionProviderInterface: ';

    public function supports(string $providerClass): bool
    {
        return class_exists($providerClass) && is_subclass_of($providerClass, ExtensionProviderInterface::class);
    }

    public function create(string $providerClass, ContainerInterface $container): ExtensionProviderInterface
    {
        if (!$this->supports($providerClass)) {
            throw new InvalidArgumentException(self::ERROR_NOT_SUPPORTED . $providerClass);
        }

        if ($container->has($providerClass)) {
            $instance = $container->get($providerClass);
        } else {
            $instance = new $providerClass();
        }

        if (!$instance instanceof ExtensionProviderInterface) {
            throw new InvalidArgumentException(self::ERROR_NOT_SUPPORTED . $providerClass);
        }

        return $instance;
    }
}
