<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Config;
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
        $origin = $request->getHeaderLine('Origin');

        $originToAllow = $this->resolveAllowedOrigin($origin, $allowedOrigins);

        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            if ($origin !== '' && $originToAllow === null) {
                return new Psr7Response(403, ['Vary' => 'Origin']);
            }
            $response = new Psr7Response(204);
            return $this->addCorsHeaders($response, $originToAllow);
        }

        $response = $handler->handle($request);
        if ($originToAllow !== null) {
            return $this->addCorsHeaders($response, $originToAllow);
        }

        if ($origin !== '') {
            return $response->withHeader('Vary', 'Origin');
        }

        return $response;
    }

    private function resolveAllowedOrigin(string $origin, array $allowedOrigins): ?string
    {
        if (in_array('*', $allowedOrigins, true)) {
            return $origin !== '' ? $origin : '*';
        }

        if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
            return $origin;
        }

        return null;
    }

    private function addCorsHeaders(ResponseInterface $response, ?string $originToAllow): ResponseInterface
    {
        if ($originToAllow === null) {
            return $response;
        }

        $allowedMethods = implode(', ', (array)Config::get('cors.allowed_methods', ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS']));
        $allowedHeaders = implode(', ', (array)Config::get('cors.allowed_headers', ['Content-Type', 'Authorization', 'X-Requested-With', 'X-Correlation-ID', 'Idempotency-Key']));
        $exposedHeaders = implode(', ', (array)Config::get('cors.exposed_headers', ['X-Correlation-ID', 'X-Total-Count']));
        $maxAge = (string)Config::get('cors.max_age', 86400);

        return $response
            ->withHeader('Access-Control-Allow-Origin', $originToAllow)
            ->withHeader('Access-Control-Allow-Methods', $allowedMethods)
            ->withHeader('Access-Control-Allow-Headers', $allowedHeaders)
            ->withHeader('Access-Control-Expose-Headers', $exposedHeaders)
            ->withHeader('Access-Control-Max-Age', $maxAge)
            ->withHeader('Vary', 'Origin');
    }
}

