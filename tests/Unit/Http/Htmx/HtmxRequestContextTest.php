<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Htmx;

use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\HtmxRequestKind;
use App\Domain\Enums\ViewKind;
use App\Http\Htmx\HtmxRequestContext;
use App\Http\Psr7Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HtmxRequestContextTest extends TestCase
{
    public static function headerMatrix(): array
    {
        return [
            'no htmx headers' => [[], HtmxRequestKind::Full, false, false, false, null],
            'plain htmx request' => [[HtmxHeader::Request->value => 'true'], HtmxRequestKind::Fragment, true, false, true, ViewKind::Fragment],
            'partial request type' => [[HtmxHeader::Request->value => 'true', HtmxHeader::RequestType->value => 'partial'], HtmxRequestKind::Fragment, true, false, true, ViewKind::Fragment],
            'full request type' => [[HtmxHeader::Request->value => 'true', HtmxHeader::RequestType->value => 'full'], HtmxRequestKind::Full, true, false, false, ViewKind::Page],
            'boosted' => [[HtmxHeader::Request->value => 'true', HtmxHeader::Boosted->value => 'true'], HtmxRequestKind::Boosted, true, true, false, ViewKind::Page],
            'boosted with partial type' => [[HtmxHeader::Request->value => 'true', HtmxHeader::Boosted->value => 'true', HtmxHeader::RequestType->value => 'partial'], HtmxRequestKind::Boosted, true, true, false, ViewKind::Page],
            'history restore' => [[HtmxHeader::Request->value => 'true', HtmxHeader::HistoryRestoreRequest->value => 'true'], HtmxRequestKind::HistoryRestore, true, true, false, ViewKind::Page],
            'history restore wins over boosted' => [[HtmxHeader::Boosted->value => 'true', HtmxHeader::HistoryRestoreRequest->value => 'true'], HtmxRequestKind::HistoryRestore, false, true, false, ViewKind::Page],
            'false values' => [[HtmxHeader::Request->value => 'false', HtmxHeader::Boosted->value => 'false'], HtmxRequestKind::Full, false, false, false, null],
            'unknown request type' => [[HtmxHeader::Request->value => 'true', HtmxHeader::RequestType->value => 'weird'], HtmxRequestKind::Fragment, true, false, true, ViewKind::Fragment],
        ];
    }

    #[DataProvider('headerMatrix')]
    public function testHeadersResolveToExpectedContext(
        array $headers,
        HtmxRequestKind $kind,
        bool $isHtmx,
        bool $isBoostedNavigation,
        bool $isFragment,
        ?ViewKind $viewKind
    ): void {
        $context = HtmxRequestContext::fromHeaders(new Psr7Request('GET', '/', $headers));

        self::assertSame($kind, $context->kind);
        self::assertSame($isHtmx, $context->isHtmx);
        self::assertSame($isBoostedNavigation, $context->isBoostedNavigation());
        self::assertSame($isFragment, $context->isFragment());
        self::assertSame(!$isFragment, $context->wantsFullPage());
        self::assertSame($viewKind, $context->viewKind());
    }

    public function testFromRequestPrefersAttributeOverHeaders(): void
    {
        $request = (new Psr7Request('GET', '/', [HtmxHeader::Request->value => 'true']))
            ->withAttribute(HtmxRequestContext::ATTRIBUTE, HtmxRequestContext::of(HtmxRequestKind::Boosted));

        self::assertSame(HtmxRequestKind::Boosted, HtmxRequestContext::fromRequest($request)->kind);
    }

    public function testFromRequestFallsBackToHeadersWithoutAttribute(): void
    {
        $request = new Psr7Request('GET', '/', [HtmxHeader::Request->value => 'true', HtmxHeader::Boosted->value => 'true']);

        self::assertSame(HtmxRequestKind::Boosted, HtmxRequestContext::fromRequest($request)->kind);
    }
}

