<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Cache\Cache;
use App\Core\Container;
use App\Events\EventDispatcher;
use App\Events\Hook;
use App\Http\Middlewares\CorsMiddleware;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Middlewares\RequestIdMiddleware;
use App\Http\Middlewares\SecurityHeadersMiddleware;
use App\Http\Pipeline;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Router;
use App\Logging\handlers\StreamHandler;
use App\Logging\Logger;
use App\Security\XssFilter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class CorePipelineSecurityTest extends TestCase
{
    public function setUp(): void
    {
        Hook::clearHooks();
        $cache = new Cache(__DIR__ . '/../../storage/test_cache');
        $cache->clear();
    }

    public function testHookActionAndFilter(): void
    {
        $flag = false;
        Hook::addAction('test_action', function () use (&$flag) {
            $flag = true;
        });
        Hook::doAction('test_action');

        self::assertTrue($flag);

        Hook::addFilter('test_filter', function ($val) {
            return $val . ' world';
        });
        $result = Hook::applyFilters('test_filter', 'hello');

        self::assertSame('hello world', $result);
    }

    public function testEventDispatcher(): void
    {
        $dispatcher = new EventDispatcher();
        $called = false;
        $event = new \stdClass();
        $event->title = 'Test Event';

        $dispatcher->listen(\stdClass::class, function ($e) use (&$called) {
            $called = true;
        });

        $dispatcher->dispatch($event);

        self::assertTrue($called);
    }

    public function testCacheTagAndStampedeRemember(): void
    {
        $cache = new Cache(__DIR__ . '/../../storage/test_cache');
        $cache->tags(['threads'])->set('thread_1', 'Thread Data 1', 3600);

        self::assertSame('Thread Data 1', $cache->get('thread_1'));

        $cache->flushTags(['threads']);
        self::assertNull($cache->get('thread_1'));

        $val = $cache->remember('stampede_key', 3600, function () {
            return 'computed_val';
        });

        self::assertSame('computed_val', $val);
    }

    public function testPipelineAndMiddlewares(): void
    {
        $pipeline = new Pipeline();
        $pipeline->pipe(new RequestIdMiddleware());
        $pipeline->pipe(new SecurityHeadersMiddleware());

        $router = new Router();
        $router->get('/test', function () {
            return new Psr7Response(200, [], 'OK');
        });

        $pipeline->setFallbackHandler($router);

        $request = (new Psr7Request())->withMethod('GET');
        $request = $request->withAttribute('REQUEST_URI', '/test');
        $_SERVER['REQUEST_URI'] = '/test';

        $response = $pipeline->handle($request);

        self::assertTrue($response->hasHeader('X-Request-ID'));
        self::assertTrue($response->hasHeader('X-Frame-Options'));
    }

    public function testRateLimiterWithI18nResponse(): void
    {
        $cache = new Cache(__DIR__ . '/../../storage/test_cache');
        $cache->clear();
        $limiter = new RateLimiterMiddleware($cache, 2, 60);

        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $request = new Psr7Request();

        
        $resp1 = $limiter->process($request, $handler);
        self::assertSame(200, $resp1->getStatusCode());

        
        $resp2 = $limiter->process($request, $handler);
        self::assertSame(200, $resp2->getStatusCode());

        
        $resp3 = $limiter->process($request, $handler);
        self::assertSame(429, $resp3->getStatusCode());
        self::assertTrue($resp3->hasHeader('X-RateLimit-Limit'));
    }

    public function testXssSanitizer(): void
    {
        $input = '<script>alert("xss")</script><b>Hello</b>';
        $sanitized = XssFilter::sanitize($input);

        self::assertStringNotContainsString('<script>', $sanitized);
    }
}
