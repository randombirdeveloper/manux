<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Config;
use App\Http\Psr7Stream;
use App\Http\Security\CspNonceProvider;
use App\Http\Security\CspStyleRegistry;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $nonceProvider = null;
        if (function_exists('app')) {
            if (app()->hasBindingOrInstance(CspNonceProvider::class)) {
                $nonceProvider = app(CspNonceProvider::class);
            } else {
                $nonceProvider = CspNonceProvider::current();
            }
            app()->instance(CspNonceProvider::class, $nonceProvider);
        } else {
            $nonceProvider = CspNonceProvider::current();
        }

        $nonce = $nonceProvider->getNonce();
        $request = $request->withAttribute('csp_nonce', $nonce);
        if (class_exists(\App\View\TemplateEngine::class)) {
            \App\View\TemplateEngine::share('cspNonce', $nonce);
        }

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
                'Content-Security-Policy' => "default-src 'self'; script-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net " . CspStyleRegistry::toCspString() . "; style-src-attr 'none'; font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; img-src 'self' data: blob: https:; connect-src 'self' https: ws: wss:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self';",
            ];
        }

        $extraHashes = array_merge(CspStyleRegistry::all(), $nonceProvider->getStyleHashes());
        if (isset($headers['Content-Security-Policy'])) {
            $headers['Content-Security-Policy'] = $this->injectCspNonceAndHashes(
                (string)$headers['Content-Security-Policy'],
                $nonce,
                $extraHashes
            );
        }

        $isHttps = function_exists('is_https') ? is_https($request) : false;
        if ($isHttps && isset($headers['Content-Security-Policy'])) {
            $csp = (string)$headers['Content-Security-Policy'];
            if (!str_contains($csp, 'upgrade-insecure-requests')) {
                $headers['Content-Security-Policy'] = 'upgrade-insecure-requests; ' . $csp;
            }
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

        $contentType = $response->getHeaderLine('Content-Type');
        if (str_contains($contentType, 'text/html') && $nonce !== '') {
            $body = (string)$response->getBody();
            if ($body !== '') {
                $rewritten = (string)preg_replace('/nonce=["\'][a-f0-9]{16,64}["\']/i', 'nonce="' . $nonce . '"', $body);
                $rewritten = (string)preg_replace('/"inline(Script|Style)Nonce":"[a-f0-9]{16,64}"/i', '"inline$1Nonce":"' . $nonce . '"', $rewritten);
                if ($rewritten !== $body) {
                    $response = $response->withBody(new Psr7Stream($rewritten));
                }
            }
        }

        return $response;
    }

    private function injectCspNonceAndHashes(string $policy, string $nonce, array $extraHashes): string
    {
        $policy = str_replace(' https://cdn.tailwindcss.com', '', $policy);

        $policy = (string)preg_replace_callback(
            '/(^|;)\s*script-src\s+([^;]*)/i',
            static function (array $matches) use ($nonce): string {
                $sources = trim($matches[2]);
                if (!str_contains($sources, "'nonce-")) {
                    $sources .= " 'nonce-{$nonce}'";
                }
                return $matches[1] . ' script-src ' . $sources;
            },
            $policy
        );

        $policy = (string)preg_replace_callback(
            '/(^|;)\s*style-src\s+([^;]*)/i',
            static function (array $matches) use ($nonce, $extraHashes): string {
                $sources = trim($matches[2]);
                if (!str_contains($sources, "'nonce-")) {
                    $sources .= " 'nonce-{$nonce}'";
                }
                foreach ($extraHashes as $hash) {
                    $cleanHash = trim($hash, "' ");
                    if ($cleanHash !== '' && !str_contains($sources, $cleanHash)) {
                        $sources .= " '{$cleanHash}'";
                    }
                }
                return $matches[1] . ' style-src ' . $sources;
            },
            $policy
        );

        return $policy;
    }

    private function allowDebugInlineStyles(string $policy): string
    {
        $policy = (string)preg_replace_callback(
            '/(^|;)\s*style-src\s+([^;]*)/i',
            static function (array $matches): string {
                $sources = preg_replace("/\s*'(?:sha256-[^']+|nonce-[^']+)'\s*/i", ' ', $matches[2]) ?? $matches[2];
                $sources = preg_replace('/\s+/', ' ', trim($sources)) ?? trim($sources);

                if (!str_contains($sources, "'unsafe-inline'")) {
                    $sources .= " 'unsafe-inline'";
                }

                return $matches[1] . ' style-src ' . trim($sources);
            },
            $policy
        );

        return (string)preg_replace(
            '/(^|;)\s*style-src-attr\s+[^;]*/i',
            '$1 style-src-attr \'unsafe-inline\'',
            $policy
        );
    }
}
