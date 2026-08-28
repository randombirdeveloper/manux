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
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            $response = new Psr7Response(204);
            return $this->addCorsHeaders($response, $request);
        }

        $response = $handler->handle($request);
        return $this->addCorsHeaders($response, $request);
    }

    private function addCorsHeaders(ResponseInterface $response, ServerRequestInterface $request): ResponseInterface
    {
        $allowedOrigins = Config::get('cors.allowed_origins', ['*']);
        $origin = $request->getHeaderLine('Origin');

        $originToAllow = '*';
        if (!empty($origin) && !in_array('*', $allowedOrigins, true)) {
            if (in_array($origin, $allowedOrigins, true)) {
                $originToAllow = $origin;
            }
        } elseif (!empty($origin) && in_array('*', $allowedOrigins, true)) {
            $originToAllow = $origin;
        }

        $allowedMethods = implode(', ', Config::get('cors.allowed_methods', ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS']));
        $allowedHeaders = implode(', ', Config::get('cors.allowed_headers', ['Content-Type', 'Authorization', 'X-Requested-With', 'X-Correlation-ID', 'Idempotency-Key']));
        $exposedHeaders = implode(', ', Config::get('cors.exposed_headers', ['X-Correlation-ID', 'X-Total-Count']));
        $maxAge = (string)Config::get('cors.max_age', 86400);

        return $response
            ->withHeader('Access-Control-Allow-Origin', $originToAllow)
            ->withHeader('Access-Control-Allow-Methods', $allowedMethods)
            ->withHeader('Access-Control-Allow-Headers', $allowedHeaders)
            ->withHeader('Access-Control-Expose-Headers', $exposedHeaders)
            ->withHeader('Access-Control-Max-Age', $maxAge);
    }
}
