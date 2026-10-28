<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Core\Container;
use App\Exceptions\RouteBindingException;
use BackedEnum;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionFunctionAbstract;
use ReflectionNamedType;

final class RouteParameterBinder
{
    private static array $parameterMetadataCache = [];

    public function __construct(private Container $container)
    {
    }

    public static function clearCache(): void
    {
        self::$parameterMetadataCache = [];
    }

    public function resolveArguments(ReflectionFunctionAbstract $reflection, ServerRequestInterface $request, ?string $cacheKey = null): array
    {
        $arguments = [];
        $attributes = $request->getAttributes();

        if ($cacheKey !== null && isset(self::$parameterMetadataCache[$cacheKey])) {
            $paramsMetadata = self::$parameterMetadataCache[$cacheKey];
        } else {
            $paramsMetadata = [];
            foreach ($reflection->getParameters() as $param) {
                $type = $param->getType();
                $typeName = '';
                if ($type instanceof ReflectionNamedType) {
                    $typeName = $type->getName();
                }
                $paramName = $param->getName();
                $paramsMetadata[] = [
                    'name' => $paramName,
                    'typeName' => $typeName,
                    'isRequest' => ($typeName !== '' && is_a($typeName, ServerRequestInterface::class, true))
                        || ($typeName === '' && ($paramName === 'request' || $paramName === 'req')),
                    'isDefaultAvailable' => $param->isDefaultValueAvailable(),
                    'defaultValue' => $param->isDefaultValueAvailable() ? $param->getDefaultValue() : null,
                    'allowsNull' => $param->allowsNull(),
                    'isBuiltin' => ($type instanceof ReflectionNamedType && $type->isBuiltin()),
                ];
            }
            if ($cacheKey !== null) {
                self::$parameterMetadataCache[$cacheKey] = $paramsMetadata;
            }
        }

        foreach ($paramsMetadata as $meta) {
            if ($meta['isRequest']) {
                $arguments[] = $request;
                continue;
            }

            $paramName = $meta['name'];
            $typeName = $meta['typeName'];
            $val = $attributes[$paramName] ?? null;

            if ($val === null) {
                if ($paramName === 'id' && isset($attributes['threadId'])) {
                    $val = $attributes['threadId'];
                } elseif ($paramName === 'threadId' && isset($attributes['id'])) {
                    $val = $attributes['id'];
                } elseif ($paramName === 'conversationId' && isset($attributes['id'])) {
                    $val = $attributes['id'];
                } elseif ($paramName === 'id' && isset($attributes['conversationId'])) {
                    $val = $attributes['conversationId'];
                } elseif ($paramName === 'userId' && isset($attributes['id'])) {
                    $val = $attributes['id'];
                } elseif ($paramName === 'id' && isset($attributes['userId'])) {
                    $val = $attributes['userId'];
                } elseif ($typeName === 'array' && ($paramName === 'vars' || $paramName === 'args')) {
                    $val = $attributes;
                }
            }

            if ($val !== null) {
                $arguments[] = $this->convertArgument($val, $typeName, $paramName);
            } elseif ($meta['isDefaultAvailable']) {
                $arguments[] = $meta['defaultValue'];
            } elseif ($meta['allowsNull']) {
                $arguments[] = null;
            } elseif ($typeName !== '' && !$meta['isBuiltin']) {
                $arguments[] = $this->container->get($typeName);
            } else {
                throw new RouteBindingException(__('errors.route_parameter_missing', ['parameter' => $paramName]));
            }
        }

        return $arguments;
    }

    private function convertArgument(mixed $value, string $typeName, string $parameter): mixed
    {
        if ($typeName === '' || $typeName === 'mixed') {
            return $value;
        }

        if ($typeName === 'string') {
            return (string)$value;
        }

        if ($typeName === 'int' && preg_match('/^-?\d+$/', (string)$value) === 1) {
            return (int)$value;
        }

        if ($typeName === 'float' && is_numeric($value)) {
            return (float)$value;
        }

        if ($typeName === 'bool' && in_array(strtolower((string)$value), ['1', '0', 'true', 'false'], true)) {
            return in_array(strtolower((string)$value), ['1', 'true'], true);
        }

        if (enum_exists($typeName) && is_subclass_of($typeName, BackedEnum::class)) {
            $cases = $typeName::cases();
            $integerBacked = isset($cases[0]) && is_int($cases[0]->value);
            $backingValue = $integerBacked && preg_match('/^-?\d+$/', (string)$value) === 1 ? (int)$value : (string)$value;
            $resolved = $typeName::tryFrom($backingValue);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        if (!$this->isBuiltinType($typeName)) {
            return $this->container->get($typeName);
        }

        throw new RouteBindingException(__('errors.route_parameter_invalid', ['parameter' => $parameter]));
    }

    private function isBuiltinType(string $typeName): bool
    {
        return in_array($typeName, ['array', 'bool', 'callable', 'float', 'int', 'iterable', 'mixed', 'null', 'object', 'resource', 'string'], true);
    }
}
