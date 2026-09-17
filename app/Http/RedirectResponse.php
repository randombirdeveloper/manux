<?php

declare(strict_types=1);

namespace App\Http;

use App\Core\Routing\RouteCatalog;

class RedirectResponse extends Psr7Response
{
    public function __construct(string $targetUrl, int $statusCode = 302, array $headers = [])
    {
        $headers['Location'] = $targetUrl;
        parent::__construct($statusCode, $headers, '');
    }

    public function getTargetUrl(): string
    {
        return $this->getHeaderLine('Location');
    }

    public static function to(string $to, array $params = [], int $status = 302, ?string $locale = null): self
    {
        $url = self::resolveTarget($to, $params, $locale);
        return new self($url, $status);
    }

    public static function route(string $name, array $params = [], int $status = 302, ?string $locale = null): self
    {
        $url = function_exists('route') ? route($name, $params, $locale) : $name;
        return new self($url, $status);
    }

    public function with(string $key, mixed $value): self
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            $_SESSION['_flash'] = [];
        }
        $_SESSION['_flash'][$key] = $value;
        $_SESSION['flash_' . $key] = $value;
        return $this;
    }

    private static function resolveTarget(string $to, array $params = [], ?string $locale = null): string
    {
        if (str_starts_with($to, 'http://') || str_starts_with($to, 'https://')) {
            return $to;
        }

        if (function_exists('route') && RouteCatalog::getDefaultInstance()->has($to)) {
            return route($to, $params, $locale);
        }

        if (str_starts_with($to, '/')) {
            return function_exists('site_url') ? site_url($to) : $to;
        }

        return function_exists('site_url') ? site_url('/' . $to) : ('/' . $to);
    }
}
