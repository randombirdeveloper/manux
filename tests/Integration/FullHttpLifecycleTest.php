<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Core\Container;
use App\Core\App;
use App\Http\Pipeline;
use App\Http\Router;
use App\Http\Psr7Request;
use App\Http\Middlewares\LocaleMiddleware;
use App\Http\Middlewares\RequestIdMiddleware;
use App\Http\Middlewares\SecurityHeadersMiddleware;
use App\Http\Middlewares\CorsMiddleware;

class FullHttpLifecycleTest extends TestCase
{
    public function testFullRequestProcessingThroughPipelineAndRouter(): void
    {
        $container = Container::getInstance();
        $translator = new \App\I18n\Translator('tr');

        $router = new Router($container);
        $router->get('/api/v1/ping', function ($req) use ($translator) {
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

        $request = new Psr7Request('GET', '/api/v1/ping?lang=tr', ['X-App-Locale' => 'tr']);
        $response = $app->handle($request);

        assert($response->getStatusCode() === 200, 'Lifecycle status code should be 200');
        assert(!empty($response->getHeaderLine('X-Request-ID')), 'Response should contain X-Request-ID header from middleware');
        assert(!empty($response->getHeaderLine('X-Content-Type-Options')), 'Response should contain Security headers');

        $body = json_decode((string)$response->getBody(), true);
        assert($body['ping'] === 'pong', 'JSON body ping should match pong');
        assert(!empty($body['request_id']), 'JSON body should contain request_id attribute passed from middleware');
    }
}
