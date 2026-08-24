<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class GlobalErrorHandler
{
    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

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
        self::logException($exception);
        self::renderResponse($exception);
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            $exception = new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']);
            self::handleException($exception);
        }
    }

    private static function logException(Throwable $exception): void
    {
        $logDir = __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/app.log';
        $entry = sprintf(
            "[%s] ERROR: %s in %s:%d\nStack Trace:\n%s\n",
            date('Y-m-d H:i:s'),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );
        @file_put_contents($logFile, $entry, FILE_APPEND);
    }

    public static function renderResponse(Throwable $exception): void
    {
        if (headers_sent()) {
            return;
        }

        $isApi = isset($_SERVER['REQUEST_URI']) && str_contains($_SERVER['REQUEST_URI'], '/api/');
        $statusCode = 500;

        if ($isApi) {
            header('Content-Type: application/problem+json', true, $statusCode);
            echo json_encode([
                'type' => 'https://tools.ietf.org/html/rfc7807',
                'title' => __('errors.internal_error'),
                'status' => $statusCode,
                'detail' => __('errors.fatal_error'),
                'timestamp' => date('c'),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        header('Content-Type: text/html; charset=UTF-8', true, $statusCode);
        $title = __('errors.internal_error');
        $msg = __('errors.fatal_error');

        echo "<!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <title>{$title}</title>
            <style>
                body { background: #090d16; color: #f8fafc; font-family: system-ui, sans-serif; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
                .card { background: #1e293b; border: 1px solid rgba(255,255,255,0.1); padding: 2.5rem; border-radius: 1rem; text-align: center; max-width: 480px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.5); }
                h1 { color: #f43f5e; margin-top: 0; font-size: 1.75rem; }
                p { color: #94a3b8; line-height: 1.6; }
                .btn { display: inline-block; background: #0284c7; color: #fff; text-decoration: none; padding: 0.75rem 1.5rem; border-radius: 0.5rem; margin-top: 1rem; font-weight: 600; }
            </style>
        </head>
        <body>
            <div class='card'>
                <h1>{$title}</h1>
                <p>{$msg}</p>
                <a href='/' class='btn'>Return Home</a>
            </div>
        </body>
        </html>";
        exit;
    }
}
