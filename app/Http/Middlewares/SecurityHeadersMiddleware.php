<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Config;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $headers = Config::get('security.headers', []);

        if (empty($headers)) {
            $headers = [
                'X-Frame-Options' => 'SAMEORIGIN',
                'X-Content-Type-Options' => 'nosniff',
                'X-XSS-Protection' => '1; mode=block',
                'Referrer-Policy' => 'strict-origin-when-cross-origin',
                'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains; preload',
                'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
                'X-Permitted-Cross-Domain-Policies' => 'none',
                'Content-Security-Policy' => "default-src 'self'; script-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://cdn.tailwindcss.com; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net 'sha256-47DEQpj8HBSa+/TImW+5JCeuQeRkm5NMpJWZG3hSuFU=' 'sha256-4Hp34kejS2ebnG2znG00qXJODVa0mXDBGtDnbB1o+dk='; style-src-attr 'none'; font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; img-src 'self' data: blob: https:; connect-src 'self' https: ws: wss:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self';",
            ];
        }

        $isDebug = false;
        if (isset($_ENV['APP_DEBUG'])) {
            $isDebug = filter_var($_ENV['APP_DEBUG'], FILTER_VALIDATE_BOOLEAN);
        } elseif (class_exists(Config::class)) {
            $isDebug = (bool)Config::get('app.debug', false);
        }

        if ($isDebug && isset($headers['Content-Security-Policy'])) {
            $headers['Content-Security-Policy'] = $this->allowDebugInlineStyles(
                (string)$headers['Content-Security-Policy']
            );
        }

        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    private function allowDebugInlineStyles(string $policy): string
    {
        $policy = (string)preg_replace_callback(
            '/(^|;)\s*style-src\s+([^;]*)/i',
            static function (array $matches): string {
                $sources = preg_replace("/\s*'sha256-[^']+'\s*/i", ' ', $matches[2]) ?? $matches[2];
                $sources = preg_replace('/\s+/', ' ', trim($sources)) ?? trim($sources);

                if (!str_contains($sources, "'unsafe-inline'")) {
                    $sources .= " 'unsafe-inline'";
                }

                return $matches[1] . ' style-src ' . trim($sources);
            },
            $policy
        );

        $policy = (string)preg_replace(
            '/(^|;)\s*style-src-attr\s+[^;]*/i',
            '$1 style-src-attr \'unsafe-inline\'',
            $policy
        );

        return (string)preg_replace_callback(
            '/(^|;)\s*script-src\s+([^;]*)/i',
            static function (array $matches): string {
                $sources = trim($matches[2]);

                if (!str_contains($sources, "'unsafe-inline'")) {
                    $sources .= " 'unsafe-inline'";
                }
                if (!str_contains($sources, "'unsafe-eval'")) {
                    $sources .= " 'unsafe-eval'";
                }

                return $matches[1] . ' script-src ' . trim($sources);
            },
            $policy
        );
    }
}
