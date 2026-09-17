<?php

declare(strict_types=1);

namespace Framework\Container;

use Closure;
use Framework\Container\Exception\ContainerException;
use Framework\Container\Exception\EntryNotFoundException;
use Framework\Contracts\ScopedContainerInterface;
use Framework\Contracts\ServiceBinderInterface;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionNamedType;

class Container implements ContainerInterface, ServiceBinderInterface, ScopedContainerInterface
{
    private const ERROR_CIRCULAR = 'Circular dependency detected: ';
    private const ERROR_NOT_FOUND = 'No entry found for identifier: ';
    public const ERROR_CLASS_NOT_FOUND = 'Class does not exist: ';
    private const ERROR_NOT_INSTANTIABLE = 'Class is not instantiable: ';
    private const ERROR_PARAM_UNRESOLVABLE = 'Cannot resolve parameter: ';

    private static ?Container $instance = null;
    private static array $constructorCache = [];

    private array $bindings = [];
    private array $instances = [];
    private array $singletons = [];
    private array $scoped = [];
    private array $scopedInstances = [];
    private array $resolving = [];

    public function __construct()
    {
        $this->instances[self::class] = $this;
        $this->instances[ContainerInterface::class] = $this;
        $this->instances[ServiceBinderInterface::class] = $this;
        $this->instances[ScopedContainerInterface::class] = $this;
    }

    public static function getInstance(): Container
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function setInstance(?Container $container): void
    {
        self::$instance = $container;
    }

    public function bind(string $abstract, mixed $concrete = null): void
    {
        if ($concrete === null) {
            $concrete = $abstract;
        }
        $this->bindings[$abstract] = $concrete;
    }

    public function singleton(string $abstract, mixed $concrete = null): void
    {
        $this->bind($abstract, $concrete);
        $this->singletons[$abstract] = true;
    }

    public function scoped(string $abstract, mixed $concrete = null): void
    {
        $this->bind($abstract, $concrete);
        $this->scoped[$abstract] = true;
    }

    public function instance(string $abstract, mixed $instance): void
    {
        $this->instances[$abstract] = $instance;
    }

    public function forgetScoped(): void
    {
        $this->scopedInstances = [];
    }

    public function get(string $id): mixed
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (isset($this->scopedInstances[$id])) {
            return $this->scopedInstances[$id];
        }

        if (!$this->has($id)) {
            throw new EntryNotFoundException(self::ERROR_NOT_FOUND . $id);
        }

        if (isset($this->resolving[$id])) {
            throw new ContainerException(self::ERROR_CIRCULAR . $id);
        }

        $this->resolving[$id] = true;

        try {
            $concrete = $this->bindings[$id] ?? $id;

            if ($concrete instanceof Closure) {
                $object = $concrete($this);
            } else {
                $object = $this->build($concrete);
            }

            if (isset($this->singletons[$id])) {
                $this->instances[$id] = $object;
            } elseif (isset($this->scoped[$id])) {
                $this->scopedInstances[$id] = $object;
            }

            return $object;
        } finally {
            unset($this->resolving[$id]);
        }
    }

    public function has(string $id): bool
    {
        if (isset($this->bindings[$id]) || isset($this->instances[$id]) || isset($this->scopedInstances[$id])) {
            return true;
        }

        if (class_exists($id)) {
            $metadata = $this->getConstructorMetadata($id);
            return $metadata['isInstantiable'];
        }

        return false;
    }

    public function make(string $concrete, array $parameters = []): object
    {
        return $this->build($concrete, $parameters);
    }

    private function build(string $concrete, array $overrideParameters = []): object
    {
        $metadata = $this->getConstructorMetadata($concrete);

        if (!$metadata['isInstantiable']) {
            throw new ContainerException(self::ERROR_NOT_INSTANTIABLE . $concrete);
        }

        if (!$metadata['hasConstructor']) {
            return new $concrete();
        }

        $dependencies = [];
        foreach ($metadata['parameters'] as $param) {
            $paramName = $param['paramName'];
            if (array_key_exists($paramName, $overrideParameters)) {
                $dependencies[] = $overrideParameters[$paramName];
                continue;
            }

            if ($param['isClass']) {
                $typeName = $param['typeName'];
                if ($param['hasDefault'] && !$this->has($typeName) && !$param['typeIsInstantiable']) {
                    $dependencies[] = $param['defaultValue'];
                } else {
                    $dependencies[] = $this->get($typeName);
                }
            } else {
                if ($param['hasDefault']) {
                    $dependencies[] = $param['defaultValue'];
                } else {
                    throw new ContainerException(self::ERROR_PARAM_UNRESOLVABLE . $paramName);
                }
            }
        }

        return $metadata['reflector']->newInstanceArgs($dependencies);
    }

    private function getConstructorMetadata(string $concrete): array
    {
        if (isset(self::$constructorCache[$concrete])) {
            return self::$constructorCache[$concrete];
        }

        if (!class_exists($concrete)) {
            return self::$constructorCache[$concrete] = [
                'isInstantiable' => false,
                'hasConstructor' => false,
                'reflector' => null,
                'parameters' => [],
            ];
        }

        $reflector = new ReflectionClass($concrete);
        $isInstantiable = $reflector->isInstantiable();

        if (!$isInstantiable) {
            return self::$constructorCache[$concrete] = [
                'isInstantiable' => false,
                'hasConstructor' => false,
                'reflector' => $reflector,
                'parameters' => [],
            ];
        }

        $constructor = $reflector->getConstructor();

        if ($constructor === null) {
            return self::$constructorCache[$concrete] = [
                'isInstantiable' => true,
                'hasConstructor' => false,
                'reflector' => $reflector,
                'parameters' => [],
            ];
        }

        $parameters = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();
            $isClass = ($type instanceof ReflectionNamedType && !$type->isBuiltin());
            $typeName = $isClass ? $type->getName() : null;
            $hasDefault = $parameter->isDefaultValueAvailable();
            $defaultValue = $hasDefault ? $parameter->getDefaultValue() : null;

            $typeIsInstantiable = false;
            if ($isClass && $typeName !== null) {
                if (class_exists($typeName)) {
                    $typeReflector = new ReflectionClass($typeName);
                    $typeIsInstantiable = $typeReflector->isInstantiable();
                }
            }

            $parameters[] = [
                'isClass' => $isClass,
                'typeName' => $typeName,
                'hasDefault' => $hasDefault,
                'defaultValue' => $defaultValue,
                'paramName' => $parameter->getName(),
                'typeIsInstantiable' => $typeIsInstantiable,
            ];
        }

        return self::$constructorCache[$concrete] = [
            'isInstantiable' => true,
            'hasConstructor' => true,
            'reflector' => $reflector,
            'parameters' => $parameters,
        ];
    }
}
