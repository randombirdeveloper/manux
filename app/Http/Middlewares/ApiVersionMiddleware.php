<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class ApiVersionMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $uri = $request->getUri()->getPath();

        if (str_contains($uri, '/api/v1/') || str_contains($uri, '/api/v2/')) {
            $version = str_contains($uri, '/api/v1/') ? 'v1' : 'v2';
            $response = $response
                ->withHeader('X-API-Version', $version)
                ->withHeader('Deprecation', '@1798761600')
                ->withHeader('Sunset', 'Sun, 01 Jan 2028 00:00:00 GMT')
                ->withHeader('Link', '</api/v3/>; rel="successor-version"');
        } elseif (str_contains($uri, '/api/v3/')) {
            $response = $response->withHeader('X-API-Version', 'v3');
        }

        return $response;
    }
}
