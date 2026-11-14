<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Config;
use App\Domain\Enums\HttpHeader;
use App\Http\Headers\VaryHeader;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class CorsMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $allowedOrigins = (array)Config::get('cors.allowed_origins', ['*']);
        $supportsCredentials = (bool)Config::get('cors.supports_credentials', false);
        $origin = $request->getHeaderLine('Origin');

        $originToAllow = $this->resolveAllowedOrigin($origin, $allowedOrigins, $supportsCredentials);

        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            if ($origin !== '' && $originToAllow === null) {
                return new Psr7Response(403, ['Vary' => 'Origin']);
            }
            $effectiveOrigin = $originToAllow ?? (in_array('*', $allowedOrigins, true) ? '*' : ($allowedOrigins[0] ?? null));
            $response = new Psr7Response(204);
            return $this->addCorsHeaders($response, $effectiveOrigin, $supportsCredentials && $origin !== '');
        }

        $response = $handler->handle($request);
        if ($originToAllow !== null) {
            return $this->addCorsHeaders($response, $originToAllow, $supportsCredentials);
        }

        if ($origin !== '') {
            return VaryHeader::merge($response, HttpHeader::Origin);
        }

        return $response;
    }

    private function resolveAllowedOrigin(string $origin, array $allowedOrigins, bool $supportsCredentials): ?string
    {
        if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
            return $origin;
        }

        if (in_array('*', $allowedOrigins, true)) {
            if (!$supportsCredentials) {
                return $origin !== '' ? $origin : '*';
            }
            if ($origin !== '') {
                $parsedHost = parse_url($origin, PHP_URL_HOST);
                if (is_string($parsedHost) && in_array($parsedHost, ['localhost', '127.0.0.1', '::1'], true)) {
                    return $origin;
                }
            }
        }

        return null;
    }

    private function addCorsHeaders(ResponseInterface $response, ?string $originToAllow, bool $supportsCredentials): ResponseInterface
    {
        $allowedMethods = implode(', ', (array)Config::get('cors.allowed_methods', ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS']));
        $allowedHeaders = implode(', ', (array)Config::get('cors.allowed_headers', ['Content-Type', 'Authorization', 'X-Requested-With', 'X-Correlation-ID', 'Idempotency-Key']));
        $exposedHeaders = implode(', ', (array)Config::get('cors.exposed_headers', ['X-Correlation-ID', 'X-Total-Count']));
        $maxAge = (string)Config::get('cors.max_age', 86400);

        $response = $response
            ->withHeader('Access-Control-Allow-Methods', $allowedMethods)
            ->withHeader('Access-Control-Allow-Headers', $allowedHeaders)
            ->withHeader('Access-Control-Expose-Headers', $exposedHeaders)
            ->withHeader('Access-Control-Max-Age', $maxAge);

        $response = VaryHeader::merge($response, HttpHeader::Origin);

        if ($originToAllow !== null) {
            $response = $response->withHeader('Access-Control-Allow-Origin', $originToAllow);
            if ($supportsCredentials && $originToAllow !== '*') {
                $response = $response->withHeader('Access-Control-Allow-Credentials', 'true');
            }
        }

        return $response;
    }
}
