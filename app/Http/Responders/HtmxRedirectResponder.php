<?php

declare(strict_types=1);

namespace App\Http\Responders;

use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\HttpHeader;
use App\Http\Htmx\HtmxRequestContext;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class HtmxRedirectResponder
{
    private const HTML_CONTENT_TYPE = 'text/html; charset=UTF-8';
    private const STATUS_OK = 200;
    private const STATUS_FOUND = 302;

    public static function toUrl(string $url, array $extraHeaders = []): Psr7Response
    {
        return new Psr7Response(self::STATUS_OK, [
            HtmxHeader::Redirect->value => $url,
            HttpHeader::ContentType->value => self::HTML_CONTENT_TYPE,
        ] + $extraHeaders, '');
    }

    public static function forRequest(ServerRequestInterface $request, string $url): Psr7Response
    {
        if (HtmxRequestContext::fromRequest($request)->isHtmx) {
            return self::toUrl($url);
        }

        return new Psr7Response(self::STATUS_FOUND, [HttpHeader::Location->value => $url], '');
    }
}

