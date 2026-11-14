<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\SpaNavigation;

use App\Domain\Enums\HttpHeader;
use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\SpeculationAction;
use App\Domain\Enums\SpeculationEagerness;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\SpaNavigationPlugin\Controllers\SpeculationRulesController;
use App\Plugins\SpaNavigationPlugin\Infrastructure\Http\Middlewares\SpeculationRulesHeaderMiddleware;
use App\Plugins\SpaNavigationPlugin\Services\SpeculationRulesBuilder;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SpeculationRulesTest extends TestCase
{
    public function testBuilderProducesValidStructure(): void
    {
        $builder = new SpeculationRulesBuilder();
        $rules = $builder->build(SpeculationAction::Prerender, SpeculationEagerness::Moderate);

        self::assertArrayHasKey('prerender', $rules);
        self::assertCount(1, $rules['prerender']);
        self::assertSame('document', $rules['prerender'][0]['source']);
        self::assertSame('moderate', $rules['prerender'][0]['eagerness']);

        $json = $builder->toJson();
        $decoded = json_decode($json, true);
        self::assertIsArray($decoded);
        self::assertArrayHasKey('prerender', $decoded);
    }

    public function testControllerReturnsSpeculationRulesContentType(): void
    {
        $builder = new SpeculationRulesBuilder();
        $controller = new SpeculationRulesController($builder);

        $request = new Psr7Request('GET', '/navigation/speculation-rules.json');
        $response = $controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/speculationrules+json', $response->getHeaderLine(HttpHeader::ContentType->value));
        self::assertStringContainsString('prerender', (string)$response->getBody());
    }

    public function testMiddlewareAddsHeaderForEligibleGetRequests(): void
    {
        $middleware = new SpeculationRulesHeaderMiddleware();
        $request = (new Psr7Request('GET', '/topics/general'))
            ->withHeader(HttpHeader::Accept->value, 'text/html,application/xhtml+xml');

        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        self::assertTrue($response->hasHeader(HttpHeader::SpeculationRules->value));
        self::assertSame('"/navigation/speculation-rules.json"', $response->getHeaderLine(HttpHeader::SpeculationRules->value));
    }

    public function testMiddlewareSkipsNonGetOrHtmxOrAdminRequests(): void
    {
        $middleware = new SpeculationRulesHeaderMiddleware();
        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $postReq = new Psr7Request('POST', '/topics');
        self::assertFalse($middleware->process($postReq, $handler)->hasHeader(HttpHeader::SpeculationRules->value));

        $htmxReq = (new Psr7Request('GET', '/topics'))->withHeader(HtmxHeader::Request->value, 'true');
        self::assertFalse($middleware->process($htmxReq, $handler)->hasHeader(HttpHeader::SpeculationRules->value));

        $adminReq = new Psr7Request('GET', '/admin/dashboard');
        self::assertFalse($middleware->process($adminReq, $handler)->hasHeader(HttpHeader::SpeculationRules->value));

        $apiReq = new Psr7Request('GET', '/api/v1/threads');
        self::assertFalse($middleware->process($apiReq, $handler)->hasHeader(HttpHeader::SpeculationRules->value));
    }
}

