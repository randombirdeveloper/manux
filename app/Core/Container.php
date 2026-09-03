<?php

declare(strict_types=1);

namespace App\Core;

use Psr\Container\ContainerInterface;
use Exception;

class Container implements ContainerInterface
{
    private static ?Container $instance = null;
    private array $bindings = [];
    private array $instances = [];
    private array $singletons = [];
    private array $resolving = [];

    public function __construct()
    {
        self::$instance = $this;
        $this->instances[self::class] = $this;
        $this->instances[ContainerInterface::class] = $this;
    }

    public static function getInstance(): Container
    {
        if (self::$instance === null) {
            self::$instance = new Container();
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

    public function instance(string $abstract, mixed $instance): void
    {
        $this->instances[$abstract] = $instance;
    }

    public function get(string $id): mixed
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (isset($this->resolving[$id])) {
            throw new Exception("Circular dependency detected: {$id}");
        }

        $this->resolving[$id] = true;

        try {
            if (!isset($this->bindings[$id])) {
                $this->bind($id);
            }

            $concrete = $this->bindings[$id];

            if ($concrete instanceof \Closure) {
                $object = $concrete($this);
            } else {
                $object = $this->build($concrete);
            }

            if (isset($this->singletons[$id])) {
                $this->instances[$id] = $object;
            }

            return $object;
        } finally {
            unset($this->resolving[$id]);
        }
    }

    public function has(string $id): bool
    {
        return isset($this->bindings[$id]) || isset($this->instances[$id]);
    }

    private function build(string $concrete): object
    {
        if (!class_exists($concrete)) {
            throw new Exception("Class {$concrete} does not exist.");
        }

        $reflector = new \ReflectionClass($concrete);

        if (!$reflector->isInstantiable()) {
            throw new Exception("Class {$concrete} is not instantiable.");
        }

        $constructor = $reflector->getConstructor();

        if (null === $constructor) {
            return new $concrete();
        }

        $parameters = $constructor->getParameters();
        $dependencies = [];

        foreach ($parameters as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $typeName = $type->getName();
                if (!class_exists($typeName) && !interface_exists($typeName)) {
                    throw new Exception("Target {$typeName} does not exist.");
                }
                $reflection = new \ReflectionClass($typeName);
                if ($parameter->isDefaultValueAvailable() && !$this->has($typeName) && !$reflection->isInstantiable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } else {
                    $dependencies[] = $this->get($typeName);
                }
            } else {
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } else {
                    throw new Exception("Cannot resolve parameter {$parameter->getName()} in {$concrete}");
                }
            }
        }

        return $reflector->newInstanceArgs($dependencies);
    }
}
