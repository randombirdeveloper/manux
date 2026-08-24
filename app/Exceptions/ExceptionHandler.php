<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Core\Config;
use App\Http\Psr7Response;
use App\I18n\Translator;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

class ExceptionHandler
{
    private Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    public function handle(Throwable $exception, ?ServerRequestInterface $request = null): Psr7Response
    {
        $statusCode = 500;
        $headers = [];

        if ($exception instanceof HttpException) {
            $statusCode = $exception->getStatusCode();
            $headers = $exception->getHeaders();
        } else {
            $code = (int) $exception->getCode();
            if ($code >= 400 && $code <= 599) {
                $statusCode = $code;
            }
        }

        $isDebug = (bool) Config::get('app.debug', false);

        if ($this->shouldReturnJson($request)) {
            return $this->renderJsonResponse($exception, $statusCode, $headers, $isDebug);
        }

        return $this->renderHtmlResponse($exception, $statusCode, $headers, $isDebug);
    }

    private function shouldReturnJson(?ServerRequestInterface $request): bool
    {
        if ($request === null) {
            return isset($_SERVER['REQUEST_URI']) && str_contains($_SERVER['REQUEST_URI'], '/api/');
        }

        $path = $request->getUri()?->getPath() ?? '';
        if (str_starts_with($path, '/api/')) {
            return true;
        }

        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'application/json') || str_contains($accept, 'application/problem+json')) {
            return true;
        }

        return false;
    }

    private function renderJsonResponse(Throwable $exception, int $statusCode, array $extraHeaders, bool $isDebug): Psr7Response
    {
        $title = $this->getLocalizedTitle($statusCode);
        $detail = $isDebug || $statusCode < 500 ? $exception->getMessage() : $this->translator->trans('messages.server_error');

        $problemDetails = [
            'success' => false,
            'message' => $detail,
            'error' => $detail,
            'type' => 'https://tools.ietf.org/html/rfc7807',
            'title' => $title,
            'status' => $statusCode,
            'detail' => $detail,
            'timestamp' => date(DATE_ATOM),
        ];

        if ($exception instanceof ValidationException) {
            $problemDetails['invalid_params'] = $exception->getErrors();
            $problemDetails['errors'] = $exception->getErrors();
        }

        if ($isDebug) {
            $problemDetails['exception'] = get_class($exception);
            $problemDetails['file'] = $exception->getFile();
            $problemDetails['line'] = $exception->getLine();
            $problemDetails['trace'] = explode("\n", $exception->getTraceAsString());
        }

        $headers = array_merge(['Content-Type' => 'application/problem+json'], $extraHeaders);

        return new Psr7Response(
            $statusCode,
            $headers,
            json_encode($problemDetails, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    private function renderHtmlResponse(Throwable $exception, int $statusCode, array $extraHeaders, bool $isDebug): Psr7Response
    {
        $title = htmlspecialchars($this->getLocalizedTitle($statusCode), ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($isDebug || $statusCode < 500 ? $exception->getMessage() : $this->translator->trans('messages.server_error'), ENT_QUOTES, 'UTF-8');

        $debugHtml = '';
        if ($isDebug) {
            $file = htmlspecialchars($exception->getFile(), ENT_QUOTES, 'UTF-8');
            $line = $exception->getLine();
            $trace = htmlspecialchars($exception->getTraceAsString(), ENT_QUOTES, 'UTF-8');
            $class = htmlspecialchars(get_class($exception), ENT_QUOTES, 'UTF-8');

            $debugHtml = "
                <div class='debug-info' style='text-align:left; margin-top:1.5rem; background:#0f172a; padding:1rem; border-radius:0.5rem; overflow-x:auto; font-size:0.875rem;'>
                    <div style='color:#f43f5e; font-weight:bold; margin-bottom:0.5rem;'>{$class}</div>
                    <div style='color:#94a3b8;'>File: <code>{$file}:{$line}</code></div>
                    <pre style='color:#cbd5e1; margin-top:0.5rem; font-family:monospace; font-size:0.8rem;'>{$trace}</pre>
                </div>
            ";
        }

        $html = "<!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>{$title}</title>
            <style>
                body { background: #090d16; color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 1rem; box-sizing: border-box; }
                .card { background: #1e293b; border: 1px solid rgba(255,255,255,0.1); padding: 2.5rem; border-radius: 1rem; text-align: center; max-width: 640px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.5); }
                h1 { color: #f43f5e; margin-top: 0; font-size: 1.75rem; }
                p { color: #94a3b8; line-height: 1.6; }
                .btn { display: inline-block; background: #0284c7; color: #fff; text-decoration: none; padding: 0.75rem 1.5rem; border-radius: 0.5rem; margin-top: 1rem; font-weight: 600; }
                .btn:hover { background: #0369a1; }
            </style>
        </head>
        <body>
            <div class='card'>
                <h1>{$title}</h1>
                <p>{$message}</p>
                {$debugHtml}
                <a href='/' class='btn'>Return Home</a>
            </div>
        </body>
        </html>";

        $headers = array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $extraHeaders);

        return new Psr7Response($statusCode, $headers, $html);
    }

    private function getLocalizedTitle(int $statusCode): string
    {
        return match ($statusCode) {
            404 => $this->translator->trans('messages.not_found'),
            401 => $this->translator->trans('errors.unauthorized') !== 'errors.unauthorized' ? $this->translator->trans('errors.unauthorized') : 'Unauthorized',
            403 => $this->translator->trans('errors.forbidden') !== 'errors.forbidden' ? $this->translator->trans('errors.forbidden') : 'Forbidden',
            422 => $this->translator->trans('errors.validation_failed') !== 'errors.validation_failed' ? $this->translator->trans('errors.validation_failed') : 'Unprocessable Entity',
            default => $this->translator->trans('messages.server_error'),
        };
    }
}

