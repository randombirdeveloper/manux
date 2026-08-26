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

        if (!$flag) {
            throw new \Exception('Hook action failed to execute');
        }

        Hook::addFilter('test_filter', function ($val) {
            return $val . ' world';
        });
        $result = Hook::applyFilters('test_filter', 'hello');

        if ($result !== 'hello world') {
            throw new \Exception("Hook filter failed, got '{$result}'");
        }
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

        if (!$called) {
            throw new \Exception('Event dispatcher failed');
        }
    }

    public function testCacheTagAndStampedeRemember(): void
    {
        $cache = new Cache(__DIR__ . '/../../storage/test_cache');
        $cache->tags(['threads'])->set('thread_1', 'Thread Data 1', 3600);

        if ($cache->get('thread_1') !== 'Thread Data 1') {
            throw new \Exception('Cache set/get failed');
        }

        $cache->flushTags(['threads']);
        if ($cache->get('thread_1') !== null) {
            throw new \Exception('Cache tag flush failed');
        }

        $val = $cache->remember('stampede_key', 3600, function () {
            return 'computed_val';
        });

        if ($val !== 'computed_val') {
            throw new \Exception('Cache remember failed');
        }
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

        if (!$response->hasHeader('X-Request-ID')) {
            throw new \Exception('RequestIdMiddleware missing X-Request-ID header');
        }

        if (!$response->hasHeader('X-Frame-Options')) {
            throw new \Exception('SecurityHeadersMiddleware missing X-Frame-Options header');
        }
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

        // 1st request -> PASS
        $resp1 = $limiter->process($request, $handler);
        if ($resp1->getStatusCode() !== 200) {
            throw new \Exception('RateLimiter failed on first attempt');
        }

        // 2nd request -> PASS
        $resp2 = $limiter->process($request, $handler);
        if ($resp2->getStatusCode() !== 200) {
            throw new \Exception('RateLimiter failed on second attempt');
        }

        // 3rd request -> 429 TOO MANY REQUESTS
        $resp3 = $limiter->process($request, $handler);
        if ($resp3->getStatusCode() !== 429) {
            throw new \Exception('RateLimiter failed to block 3rd attempt');
        }

        if (!$resp3->hasHeader('X-RateLimit-Limit')) {
            throw new \Exception('RateLimiter missing RFC 6585 headers');
        }
    }

    public function testXssSanitizer(): void
    {
        $input = '<script>alert("xss")</script><b>Hello</b>';
        $sanitized = XssFilter::sanitize($input);

        if (str_contains($sanitized, '<script>')) {
            throw new \Exception('XSS sanitizer failed to remove script tag');
        }
    }
}
