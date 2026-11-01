<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Engagement\Application\Service\LeaderboardQueryService;
use App\Http\Controllers\Web\LeaderboardController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class LeaderboardControllerResponseFormatTest extends TestCase
{
    private function createController(): LeaderboardController
    {
        $queryService = $this->createMock(LeaderboardQueryService::class);
        $queryService->method('getLeaderboard')->willReturn([]);

        $view = $this->createMock(TemplateEngine::class);
        $view->method('render')->willReturn('<html><body>Leaderboard Page</body></html>');

        $translator = $this->createMock(Translator::class);
        $translator->method('trans')->willReturn('Leaderboard');

        return new LeaderboardController($queryService, $view, $translator);
    }

    public function testBrowserNavigationReturnsHtmlWithPageHeader(): void
    {
        $controller = $this->createController();
        $request = new Psr7Request('GET', '/leaderboard');
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame('page', $response->getHeaderLine('X-View-Kind'));
        $this->assertStringContainsString('Leaderboard Page', (string)$response->getBody());
    }

    public function testXmlHttpRequestWithoutAcceptJsonReturnsHtml(): void
    {
        $controller = $this->createController();
        $request = new Psr7Request('GET', '/leaderboard', [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'text/html',
        ]);
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame('page', $response->getHeaderLine('X-View-Kind'));
    }

    public function testAcceptJsonReturnsJsonWithDataHeader(): void
    {
        $controller = $this->createController();
        $request = new Psr7Request('GET', '/leaderboard', [
            'Accept' => 'application/json',
        ]);
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame('data', $response->getHeaderLine('X-View-Kind'));
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['success']);
    }

    public function testExplicitAjaxQueryParamReturnsJson(): void
    {
        $controller = $this->createController();
        $request = (new Psr7Request('GET', '/leaderboard?ajax=1'))
            ->withQueryParams(['ajax' => '1']);
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame('data', $response->getHeaderLine('X-View-Kind'));
    }
}
