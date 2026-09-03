<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Core\Container;
use App\Logging\Logger;
use Throwable;

class GlobalErrorHandler
{
    private static bool $registered = false;
    private static ?Logger $logger = null;
    private static ?ExceptionHandler $exceptionHandler = null;

    public static function register(?Logger $logger = null, ?ExceptionHandler $exceptionHandler = null): void
    {
        if (self::$registered) {
            return;
        }

        self::$logger = $logger;
        self::$exceptionHandler = $exceptionHandler;

        @ini_set('display_errors', '0');
        @ini_set('display_startup_errors', '0');

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);

        self::$registered = true;
    }

    public static function handleError(int $severity, string $message, string $file = '', int $line = 0): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        throw new \ErrorException($message, 0, $severity, $file, $line);
    }

    public static function handleException(Throwable $exception): void
    {
        $targetObLevel = (defined('PHPUNIT_COMPOSER_INSTALL') || defined('__PHPUNIT_PHAR__')) ? 1 : 0;
        while (ob_get_level() > $targetObLevel) {
            @ob_end_clean();
        }

        self::logException($exception);
        self::renderResponse($exception);
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            $targetObLevel = (defined('PHPUNIT_COMPOSER_INSTALL') || defined('__PHPUNIT_PHAR__')) ? 1 : 0;
            while (ob_get_level() > $targetObLevel) {
                @ob_end_clean();
            }
            $exception = new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']);
            self::handleException($exception);
        }
    }

    public static function logException(Throwable $exception): void
    {
        try {
            $logger = self::getLogger();
            $logger->error($exception->getMessage(), [
                'exception' => get_class($exception),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'code' => $exception->getCode(),
                'trace' => $exception->getTraceAsString(),
            ]);
        } catch (Throwable) {

            $logDir = __DIR__ . '/../../storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $entry = sprintf(
                "[%s] CRITICAL: %s in %s:%d\nStack Trace:\n%s\n",
                date('Y-m-d H:i:s'),
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine(),
                $exception->getTraceAsString()
            );
            @file_put_contents($logDir . '/app.log', $entry, FILE_APPEND);
        }
    }

    public static function renderResponse(Throwable $exception): void
    {
        if (php_sapi_name() === 'cli') {
            $file = $exception->getFile();
            $line = $exception->getLine();
            $msg = $exception->getMessage();
            $class = get_class($exception);
            fwrite(STDERR, "\n[ FATAL EXCEPTION ] {$class}: {$msg} in {$file}:{$line}\n\n");
            return;
        }

        $targetObLevel = (defined('PHPUNIT_COMPOSER_INSTALL') || defined('__PHPUNIT_PHAR__')) ? 1 : 0;
        while (ob_get_level() > $targetObLevel) {
            @ob_end_clean();
        }

        $handler = self::getExceptionHandler();
        $response = $handler->handle($exception);

        if (!headers_sent()) {
            http_response_code($response->getStatusCode());
            foreach ($response->getHeaders() as $name => $values) {
                foreach ($values as $val) {
                    header("{$name}: {$val}", false);
                }
            }
        }

        echo (string)$response->getBody();
        exit;
    }

    private static function getLogger(): Logger
    {
        if (self::$logger !== null) {
            return self::$logger;
        }

        $container = Container::getInstance();
        if ($container->has(Logger::class)) {
            return $container->get(Logger::class);
        }

        return new Logger();
    }

    private static function getExceptionHandler(): ExceptionHandler
    {
        if (self::$exceptionHandler !== null) {
            return self::$exceptionHandler;
        }

        $container = Container::getInstance();
        if ($container->has(ExceptionHandler::class)) {
            return $container->get(ExceptionHandler::class);
        }

        return new ExceptionHandler();
    }
}

