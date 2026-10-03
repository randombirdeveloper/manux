<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    public static function html(string $html, int $status = 200, array $headers = []): Psr7Response
    {
        $headers['Content-Type'] = 'text/html; charset=utf-8';
        return new Psr7Response($status, $headers, $html);
    }

    public static function json(mixed $data, int $status = 200, array $headers = []): Psr7Response
    {
        $headers['Content-Type'] = 'application/json';
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return new Psr7Response($status, $headers, (string)$json);
    }

    public static function redirect(string $targetUrl, int $status = 302, array $headers = []): RedirectResponse
    {
        return new RedirectResponse($targetUrl, $status, $headers);
    }
}
