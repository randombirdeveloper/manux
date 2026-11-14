<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Responders;

use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\HttpHeader;
use App\Http\Psr7Request;
use App\Http\Responders\HtmxRedirectResponder;
use PHPUnit\Framework\TestCase;

final class HtmxRedirectResponderTest extends TestCase
{
    public function testHtmxRequestReceivesHeaderRedirectWithOkStatus(): void
    {
        $request = (new Psr7Request('GET', 'http://localhost/x'))->withHeader(HtmxHeader::Request->value, 'true');

        $response = HtmxRedirectResponder::forRequest($request, '/login');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('/login', $response->getHeaderLine(HtmxHeader::Redirect->value));
        self::assertFalse($response->hasHeader(HttpHeader::Location->value));
    }

    public function testPlainRequestReceivesFoundRedirect(): void
    {
        $response = HtmxRedirectResponder::forRequest(new Psr7Request('GET', 'http://localhost/x'), '/login');

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/login', $response->getHeaderLine(HttpHeader::Location->value));
        self::assertFalse($response->hasHeader(HtmxHeader::Redirect->value));
    }

    public function testExtraHeadersAreAppended(): void
    {
        $response = HtmxRedirectResponder::toUrl('/', [HttpHeader::RetryAfter->value => '300']);

        self::assertSame('300', $response->getHeaderLine(HttpHeader::RetryAfter->value));
    }
}

