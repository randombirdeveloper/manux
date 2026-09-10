<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class HtmxMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $isHtmx = strtolower($request->getHeaderLine('HX-Request')) === 'true';
        $isBoosted = strtolower($request->getHeaderLine('HX-Boosted')) === 'true';
        $response = $handler->handle(
            $request->withAttribute('is_htmx', $isHtmx)
                    ->withAttribute('is_boosted', $isBoosted)
        );
        $pushUrl = $request->getAttribute('htmx_push_url');

        if ($isHtmx && is_string($pushUrl) && $pushUrl !== '') {
            return $response->withHeader('HX-Push-Url', $pushUrl);
        }

        return $response;
    }
}
