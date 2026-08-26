<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Container;
use App\Exceptions\ExceptionHandler;
use App\Logging\Logger;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

class ErrorHandlingMiddleware implements MiddlewareInterface
{
    private Container $container;

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (Throwable $e) {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            $this->logException($request, $e);
            return $this->getExceptionHandler()->handle($e, $request);
        }
    }

    private function logException(ServerRequestInterface $request, Throwable $e): void
    {
        try {
            $logger = $this->container->has(Logger::class)
                ? $this->container->get(Logger::class)
                : new Logger();

            $requestId = $request->getHeaderLine('X-Request-ID');
            if ($requestId !== '') {
                $logger->setCorrelationId($requestId);
            }

            $logger->error($e->getMessage(), [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'method' => $request->getMethod(),
                'path' => $request->getUri()?->getPath(),
            ]);
        } catch (Throwable) {

        }
    }

    private function getExceptionHandler(): ExceptionHandler
    {
        if ($this->container->has(ExceptionHandler::class)) {
            return $this->container->get(ExceptionHandler::class);
        }

        return new ExceptionHandler();
    }
}

