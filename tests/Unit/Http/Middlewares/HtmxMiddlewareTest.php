<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middlewares;

use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\HtmxRequestKind;
use App\Domain\Enums\HttpHeader;
use App\Domain\Enums\ViewKind;
use App\Http\Htmx\HtmxRequestContext;
use App\Http\Middlewares\HtmxMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class HtmxMiddlewareTest extends TestCase
{
    private HtmxMiddleware $middleware;

    protected function setUp(): void
    {
        $this->middleware = new HtmxMiddleware();
    }

    public function testNonHtmxRequestGetsFullContextAndNoViewKind(): void
    {
        $handler = $this->capturingHandler(new Psr7Response(200, ['X-Custom' => 'preserved'], 'content'));

        $response = $this->middleware->process(new Psr7Request('GET', route_path('threads.index')), $handler);

        self::assertSame(HtmxRequestKind::Full, $handler->context?->kind);
        self::assertFalse($handler->context?->isHtmx);
        self::assertFalse($response->hasHeader(HttpHeader::ViewKind->value));
        self::assertSame('preserved', $response->getHeaderLine('X-Custom'));
        self::assertSame(200, $response->getStatusCode());
    }

    public function testHeaderNamesAreCaseInsensitiveAndPlainHtmxRequestIsFragment(): void
    {
        $handler = $this->capturingHandler(new Psr7Response(200, [], 'partial_html'));

        $response = $this->middleware->process(
            new Psr7Request('GET', route_path('threads.index'), ['hx-request' => 'true']),
            $handler
        );

        self::assertSame(HtmxRequestKind::Fragment, $handler->context?->kind);
        self::assertTrue($handler->context?->isHtmx);
        self::assertSame(ViewKind::Fragment->value, $response->getHeaderLine(HttpHeader::ViewKind->value));
    }

    public function testBoostedRequestIsBoostedNavigationWithPageViewKind(): void
    {
        $handler = $this->capturingHandler(new Psr7Response(200, [], 'full_html'));

        $response = $this->middleware->process(
            new Psr7Request('GET', route_path('leaderboard.index'), [
                HtmxHeader::Request->value => 'true',
                HtmxHeader::Boosted->value => 'true',
            ]),
            $handler
        );

        self::assertSame(HtmxRequestKind::Boosted, $handler->context?->kind);
        self::assertTrue($handler->context?->isBoostedNavigation());
        self::assertSame(ViewKind::Page->value, $response->getHeaderLine(HttpHeader::ViewKind->value));
    }

    public function testHistoryRestoreIsBoostedNavigationWithPageViewKind(): void
    {
        $handler = $this->capturingHandler(new Psr7Response(200, [], 'full_html'));

        $response = $this->middleware->process(
            new Psr7Request('GET', '/categories', [
                HtmxHeader::Request->value => 'true',
                HtmxHeader::HistoryRestoreRequest->value => 'true',
            ]),
            $handler
        );

        self::assertSame(HtmxRequestKind::HistoryRestore, $handler->context?->kind);
        self::assertTrue($handler->context?->isHistoryRestore());
        self::assertTrue($handler->context?->isBoostedNavigation());
        self::assertSame(ViewKind::Page->value, $response->getHeaderLine(HttpHeader::ViewKind->value));
    }

    public function testFullRequestTypeWithoutBoostIsFullPageNotFragment(): void
    {
        $handler = $this->capturingHandler(new Psr7Response(200, [], 'full_html'));

        $response = $this->middleware->process(
            new Psr7Request('GET', '/categories', [
                HtmxHeader::Request->value => 'true',
                HtmxHeader::RequestType->value => 'full',
            ]),
            $handler
        );

        self::assertSame(HtmxRequestKind::Full, $handler->context?->kind);
        self::assertTrue($handler->context?->wantsFullPage());
        self::assertSame(ViewKind::Page->value, $response->getHeaderLine(HttpHeader::ViewKind->value));
    }

    public function testExistingViewKindHeaderIsPreserved(): void
    {
        $handler = $this->capturingHandler(new Psr7Response(200, [HttpHeader::ViewKind->value => ViewKind::Data->value], '{}'));

        $response = $this->middleware->process(
            new Psr7Request('GET', '/leaderboard', [HtmxHeader::Request->value => 'true']),
            $handler
        );

        self::assertSame(ViewKind::Data->value, $response->getHeaderLine(HttpHeader::ViewKind->value));
    }

    public function testVaryListsEveryBodyAffectingHtmxHeaderAndKeepsExistingTokens(): void
    {
        $handler = $this->capturingHandler(new Psr7Response(200, [HttpHeader::Vary->value => 'Accept-Language'], 'content'));

        $response = $this->middleware->process(new Psr7Request('GET', '/'), $handler);

        $vary = array_map('trim', explode(',', $response->getHeaderLine(HttpHeader::Vary->value)));
        self::assertSame('Accept-Language', $vary[0]);
        foreach (HtmxHeader::varying() as $header) {
            self::assertContains($header->value, $vary);
        }
        self::assertCount(count(array_unique($vary)), $vary);
    }

    public function testHtmxRequestAddsLayoutVersionHeader(): void
    {
        $mockResolver = $this->createMock(\App\Services\ThemeResolutionService::class);
        $context = new \App\Domain\ValueObjects\ForumLayoutContext('tenant_1', 'default', \App\Domain\ValueObjects\ForumLayoutMode::Sidebar, 3);
        $mockResolver->method('resolveLayoutContext')->willReturn($context);

        $middleware = new HtmxMiddleware($mockResolver);
        $request = (new Psr7Request('GET', '/topics', [HtmxHeader::Request->value => 'true']))
            ->withAttribute('tenant_id', 'tenant_1');

        $response = $middleware->process($request, $this->capturingHandler(new Psr7Response(200, [], 'partial_html')));

        self::assertSame('3', $response->getHeaderLine(HttpHeader::LayoutVersion->value));
    }

    public function testLayoutVersionHeaderIsAbsentForNonHtmxRequests(): void
    {
        $mockResolver = $this->createMock(\App\Services\ThemeResolutionService::class);
        $mockResolver->expects(self::never())->method('resolveLayoutContext');

        $response = (new HtmxMiddleware($mockResolver))->process(
            new Psr7Request('GET', '/topics'),
            $this->capturingHandler(new Psr7Response(200, [], 'full_html'))
        );

        self::assertFalse($response->hasHeader(HttpHeader::LayoutVersion->value));
    }

    private function capturingHandler(ResponseInterface $response): object
    {
        return new class ($response) implements RequestHandlerInterface {
            public ?HtmxRequestContext $context = null;

            public function __construct(private readonly ResponseInterface $response)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->context = HtmxRequestContext::fromRequest($request);
                $attribute = $request->getAttribute(HtmxRequestContext::ATTRIBUTE);
                if (!$attribute instanceof HtmxRequestContext) {
                    throw new \LogicException('context attribute missing');
                }

                return $this->response;
            }
        };
    }
}
