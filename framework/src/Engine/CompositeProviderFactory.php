<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\ProviderFactoryInterface;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;

final class CompositeProviderFactory implements ProviderFactoryInterface
{
    private const ERROR_NO_FACTORY = 'No supported provider factory found for class: ';

    private array $factories = [];

    public function __construct(array $factories = [])
    {
        foreach ($factories as $factory) {
            if ($factory instanceof ProviderFactoryInterface) {
                $this->factories[] = $factory;
            }
        }
    }

    public function addFactory(ProviderFactoryInterface $factory): self
    {
        $this->factories[] = $factory;
        return $this;
    }

    public function supports(string $providerClass): bool
    {
        foreach ($this->factories as $factory) {
            if ($factory->supports($providerClass)) {
                return true;
            }
        }
        return false;
    }

    public function create(string $providerClass, ContainerInterface $container): ExtensionProviderInterface
    {
        foreach ($this->factories as $factory) {
            if ($factory->supports($providerClass)) {
                return $factory->create($providerClass, $container);
            }
        }

        throw new InvalidArgumentException(self::ERROR_NO_FACTORY . $providerClass);
    }
}
