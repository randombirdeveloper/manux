<?php

declare(strict_types=1);

namespace App\Plugins\SpaNavigationPlugin\Infrastructure\Http\Middlewares;

use App\Domain\Enums\HttpHeader;
use App\Domain\Enums\HtmxHeader;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SpeculationRulesHeaderMiddleware implements MiddlewareInterface
{
    private const SPECULATION_RULES_PATH = '"/navigation/speculation-rules.json"';

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        if ($request->getMethod() !== 'GET') {
            return $response;
        }

        if ($request->hasHeader(HtmxHeader::Request->value)) {
            return $response;
        }

        $path = $request->getUri()->getPath();
        if (str_starts_with($path, '/api/') || str_starts_with($path, '/admin/')) {
            return $response;
        }

        $accept = $request->getHeaderLine(HttpHeader::Accept->value);
        if ($accept !== '' && !str_contains($accept, 'text/html') && !str_contains($accept, '*/*')) {
            return $response;
        }

        return $response->withHeader(HttpHeader::SpeculationRules->value, self::SPECULATION_RULES_PATH);
    }
}

