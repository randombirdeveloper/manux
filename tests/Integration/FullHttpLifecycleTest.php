<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\App;
use App\Core\Container;
use App\Http\Middlewares\CorsMiddleware;
use App\Http\Middlewares\LocaleMiddleware;
use App\Http\Middlewares\RequestIdMiddleware;
use App\Http\Middlewares\SecurityHeadersMiddleware;
use App\Http\Pipeline;
use App\Http\Psr7Request;
use App\Http\Router;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

class FullHttpLifecycleTest extends TestCase
{
    public function testFullRequestProcessingThroughPipelineAndRouter(): void
    {
        $container = Container::getInstance();
        $translator = new Translator('tr');

        $router = new Router($container);
        $router->get('/api/v1/ping', function (Psr7Request $req) use ($translator) {
            return [
                'ping' => 'pong',
                'locale' => $translator->getLocale(),
                'request_id' => $req->getAttribute('request_id'),
            ];
        });

        $pipeline = new Pipeline();
        $pipeline->pipe(new RequestIdMiddleware());
        $pipeline->pipe(new LocaleMiddleware());
        $pipeline->pipe(new SecurityHeadersMiddleware());
        $pipeline->pipe(new CorsMiddleware());

        $app = new App($container, $translator, $pipeline, $router);

        $level = ob_get_level();
        try {
            $request = new Psr7Request('GET', '/api/v1/ping?lang=tr', ['X-App-Locale' => 'tr']);
            $response = $app->handle($request);

            $this->assertSame(200, $response->getStatusCode(), 'Lifecycle status code should be 200');
            $this->assertNotEmpty($response->getHeaderLine('X-Request-ID'), 'Response should contain X-Request-ID header from middleware');
            $this->assertNotEmpty($response->getHeaderLine('X-Content-Type-Options'), 'Response should contain Security headers');

            $body = json_decode((string)$response->getBody(), true);
            $this->assertSame('pong', $body['ping'], 'JSON body ping should match pong');
            $this->assertNotEmpty($body['request_id'], 'JSON body should contain request_id attribute passed from middleware');
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }
}
