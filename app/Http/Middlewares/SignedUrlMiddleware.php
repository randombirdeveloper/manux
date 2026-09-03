<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Http\Psr7Response;
use App\Storage\ImageProcessor;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SignedUrlMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $query = $request->getQueryParams();
        $expires = filter_var($query['expires'] ?? null, FILTER_VALIDATE_INT);
        $signature = is_string($query['signature'] ?? null) ? $query['signature'] : '';
        $path = ltrim($request->getUri()->getPath(), '/');

        if (!is_int($expires) || $signature === '' || !ImageProcessor::verifySignedUrl($path, $expires, $signature)) {
            return new Psr7Response(403, ['Content-Type' => 'text/plain; charset=UTF-8'], __('errors.signed_url_invalid'));
        }

        return $handler->handle($request);
    }
}
