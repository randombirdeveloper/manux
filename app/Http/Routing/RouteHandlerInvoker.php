<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Core\Container;
use App\Http\Psr7Response;
use Closure;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionFunction;
use ReflectionMethod;

class RouteHandlerInvoker
{
    private static array $handlerReflectionCache = [];

    public static function clearCache(): void
    {
        self::$handlerReflectionCache = [];
    }

    public static function getCacheSize(): int
    {
        return count(self::$handlerReflectionCache);
    }

    public function __construct(
        private readonly Container $container,
        private readonly RouteParameterBinder $parameterBinder
    ) {
    }

    public function invoke(callable|string|array $handler, ServerRequestInterface $request): ResponseInterface
    {
        $callable = null;
        $reflection = null;
        $cacheKey = null;

        if (is_callable($handler)) {
            $callable = $handler;
            if (is_array($handler)) {
                $target = $handler[0];
                $method = (string)$handler[1];
                $cacheKey = (is_object($target) ? get_class($target) : (string)$target) . '@' . $method;
                if (!isset(self::$handlerReflectionCache[$cacheKey])) {
                    self::$handlerReflectionCache[$cacheKey] = new ReflectionMethod($target, $method);
                }
                $reflection = self::$handlerReflectionCache[$cacheKey];
            } elseif ($handler instanceof Closure) {
                $reflection = new ReflectionFunction($handler);
            } elseif (is_string($handler)) {
                $cacheKey = 'fn:' . $handler;
                if (!isset(self::$handlerReflectionCache[$cacheKey])) {
                    self::$handlerReflectionCache[$cacheKey] = new ReflectionFunction($handler);
                }
                $reflection = self::$handlerReflectionCache[$cacheKey];
            } elseif (is_object($handler)) {
                $cacheKey = get_class($handler) . '@__invoke';
                if (!isset(self::$handlerReflectionCache[$cacheKey])) {
                    self::$handlerReflectionCache[$cacheKey] = new ReflectionMethod($handler, '__invoke');
                }
                $reflection = self::$handlerReflectionCache[$cacheKey];
            } else {
                throw new InvalidArgumentException(__('errors.invalid_route_handler'));
            }
        } elseif (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = $this->container->get($class);
            $callable = [$controller, $method];
            $cacheKey = (is_object($class) ? get_class($class) : (string)$class) . '@' . $method;
            if (!isset(self::$handlerReflectionCache[$cacheKey])) {
                self::$handlerReflectionCache[$cacheKey] = new ReflectionMethod($controller, $method);
            }
            $reflection = self::$handlerReflectionCache[$cacheKey];
        } elseif (str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler, 2);
            $controller = $this->container->get($class);
            $callable = [$controller, $method];
            $cacheKey = $class . '@' . $method;
            if (!isset(self::$handlerReflectionCache[$cacheKey])) {
                self::$handlerReflectionCache[$cacheKey] = new ReflectionMethod($controller, $method);
            }
            $reflection = self::$handlerReflectionCache[$cacheKey];
        } else {
            throw new InvalidArgumentException(__('errors.invalid_route_handler'));
        }

        if (!is_callable($callable)) {
            throw new InvalidArgumentException(__('errors.invalid_route_handler'));
        }

        $arguments = $this->parameterBinder->resolveArguments($reflection, $request, $cacheKey);
        $result = call_user_func_array($callable, $arguments);

        if ($result instanceof ResponseInterface) {
            return $result;
        }

        $response = new Psr7Response();
        if (is_array($result)) {
            $response = $response->withHeader('Content-Type', 'application/json');
            $response->getBody()->write((string)json_encode($result, JSON_UNESCAPED_UNICODE));
        } else {
            $response->getBody()->write((string)$result);
        }

        return $response;
    }
}
