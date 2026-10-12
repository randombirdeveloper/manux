<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Container;
use App\Http\Pipeline;
use App\Http\PipelineFactory;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PipelineFactoryTest extends TestCase
{
    public function testPipelineFactoryCreatesDefaultPipeline(): void
    {
        $container = new Container();
        $factory = new PipelineFactory($container);
        $pipeline = $factory->create();

        self::assertInstanceOf(Pipeline::class, $pipeline);
    }

    public function testPipelineFactoryResolvesCustomMiddlewareStack(): void
    {
        $container = new Container();
        $factory = new PipelineFactory($container);

        $customMiddleware = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $response = new Psr7Response(200);
                $response->getBody()->write('from_custom_middleware');
                return $response;
            }
        };

        $container->instance('TestCustomMiddleware', $customMiddleware);
        $pipeline = $factory->create(['TestCustomMiddleware']);

        $request = new Psr7Request();
        $response = $pipeline->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('from_custom_middleware', (string)$response->getBody());
    }

    public function testPipelineFactoryDefersMiddlewareInstantiation(): void
    {
        $container = new Container();
        $factory = new PipelineFactory($container);

        $instantiated = false;
        $container->bind('DeferredMiddleware', function () use (&$instantiated): MiddlewareInterface {
            $instantiated = true;
            return new class () implements MiddlewareInterface {
                public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
                {
                    return new Psr7Response(204);
                }
            };
        });

        $pipeline = $factory->create(['DeferredMiddleware']);
        self::assertFalse($instantiated);

        $response = $pipeline->handle(new Psr7Request());
        self::assertTrue($instantiated);
        self::assertSame(204, $response->getStatusCode());
    }
}
