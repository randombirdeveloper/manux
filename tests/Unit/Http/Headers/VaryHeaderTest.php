<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Headers;

use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\HttpHeader;
use App\Http\Headers\VaryHeader;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;

final class VaryHeaderTest extends TestCase
{
    public function testMergeAddsMissingTokensAfterExistingOnes(): void
    {
        $response = VaryHeader::merge(
            new Psr7Response(200, [HttpHeader::Vary->value => 'Accept-Language, Cookie']),
            HttpHeader::Cookie,
            HtmxHeader::Boosted
        );

        self::assertSame('Accept-Language, Cookie, HX-Boosted', $response->getHeaderLine(HttpHeader::Vary->value));
    }

    public function testMergeIsCaseInsensitiveAndIdempotent(): void
    {
        $response = new Psr7Response(200, [HttpHeader::Vary->value => 'hx-request']);
        $response = VaryHeader::merge($response, HtmxHeader::Request);
        $response = VaryHeader::merge($response, HtmxHeader::Request);

        self::assertSame('hx-request', $response->getHeaderLine(HttpHeader::Vary->value));
    }

    public function testMergeCreatesHeaderWhenAbsent(): void
    {
        $response = VaryHeader::merge(new Psr7Response(200), ...HtmxHeader::varying());

        self::assertSame(
            'HX-Request, HX-Boosted, HX-History-Restore-Request, HX-Request-Type',
            $response->getHeaderLine(HttpHeader::Vary->value)
        );
    }

    public function testWildcardVaryIsLeftUntouched(): void
    {
        $response = VaryHeader::merge(new Psr7Response(200, [HttpHeader::Vary->value => '*']), HtmxHeader::Request);

        self::assertSame('*', $response->getHeaderLine(HttpHeader::Vary->value));
    }
}

