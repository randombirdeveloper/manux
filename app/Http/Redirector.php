<?php

declare(strict_types=1);

namespace App\Http;

final class Redirector
{
    public function to(string $path, array $params = [], int $status = 302, ?string $locale = null): RedirectResponse
    {
        return RedirectResponse::to($path, $params, $status, $locale);
    }

    public function route(string $name, array $params = [], int $status = 302, ?string $locale = null): RedirectResponse
    {
        return RedirectResponse::route($name, $params, $status, $locale);
    }

    public function back(int $status = 302, string $fallback = '/'): RedirectResponse
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? $fallback;
        return RedirectResponse::to((string)$referer, [], $status);
    }
}
