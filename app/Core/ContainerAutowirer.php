<?php

declare(strict_types=1);

namespace App\Core;

use Exception;
use ReflectionClass;
use ReflectionNamedType;

final class ContainerAutowirer
{
    private static array $constructorCache = [];

    public static function clearReflectionCache(): void
    {
        self::$constructorCache = [];
    }

    public function getConstructorMetadata(string $concrete): array
    {
        if (isset(self::$constructorCache[$concrete])) {
            return self::$constructorCache[$concrete];
        }

        if (!class_exists($concrete)) {
            throw new Exception("Class {$concrete} does not exist.");
        }

        $reflector = new ReflectionClass($concrete);

        if (!$reflector->isInstantiable()) {
            throw new Exception("Class {$concrete} is not instantiable.");
        }

        $constructor = $reflector->getConstructor();

        if ($constructor === null) {
            return self::$constructorCache[$concrete] = [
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
                if (!class_exists($typeName) && !interface_exists($typeName)) {
                    throw new Exception("Target {$typeName} does not exist.");
                }
                $typeReflector = new ReflectionClass($typeName);
                $typeIsInstantiable = $typeReflector->isInstantiable();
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
            'hasConstructor' => true,
            'reflector' => $reflector,
            'parameters' => $parameters,
        ];
    }

    public function canBuild(string $concrete, Container $container, array $visited = []): bool
    {
        if (isset($visited[$concrete])) {
            return false;
        }
        $visited[$concrete] = true;

        if (!class_exists($concrete)) {
            return false;
        }

        $reflector = new ReflectionClass($concrete);
        if (!$reflector->isInstantiable()) {
            return false;
        }

        $constructor = $reflector->getConstructor();
        if ($constructor === null) {
            return true;
        }

        foreach ($constructor->getParameters() as $parameter) {
            if ($parameter->isDefaultValueAvailable()) {
                continue;
            }

            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $typeName = $type->getName();
                if ($container->hasBindingOrInstance($typeName)) {
                    continue;
                }
                if (interface_exists($typeName) || !class_exists($typeName)) {
                    return false;
                }
                if (!$this->canBuild($typeName, $container, $visited)) {
                    return false;
                }
            } else {
                return false;
            }
        }

        return true;
    }

    public function build(string $concrete, Container $container): object
    {
        $meta = $this->getConstructorMetadata($concrete);

        if (!$meta['hasConstructor']) {
            return new $concrete();
        }

        $dependencies = [];
        foreach ($meta['parameters'] as $param) {
            if ($param['isClass']) {
                $typeName = $param['typeName'];
                if ($param['hasDefault'] && !$container->has($typeName)) {
                    $dependencies[] = $param['defaultValue'];
                } else {
                    $dependencies[] = $container->get($typeName);
                }
            } else {
                if ($param['hasDefault']) {
                    $dependencies[] = $param['defaultValue'];
                } else {
                    throw new Exception("Cannot resolve parameter {$param['paramName']} in {$concrete}");
                }
            }
        }

        return $meta['reflector']->newInstanceArgs($dependencies);
    }
}
