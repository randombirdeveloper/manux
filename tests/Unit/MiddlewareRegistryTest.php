<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\Core\Http\MiddlewareDefinition;
use App\Core\Http\MiddlewareRegistry;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class MiddlewareRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        MiddlewareRegistry::getDefaultInstance()->reset();
    }

    protected function tearDown(): void
    {
        MiddlewareRegistry::getDefaultInstance()->reset();
    }

    public function testAutoLoadsFeatureMiddlewares(): void
    {
        $registry = MiddlewareRegistry::getDefaultInstance();
        self::assertTrue($registry->has('two_factor'));
        $def = $registry->get('two_factor');
        self::assertNotNull($def);
        self::assertSame('two_factor', $def->getAlias());
        self::assertSame('web', $def->getScope());
    }

    public function testRegisterAndResolveInstance(): void
    {
        $registry = MiddlewareRegistry::getDefaultInstance();
        $dummy = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request);
            }
        };

        $registry->register(new MiddlewareDefinition('dummy', $dummy));
        self::assertTrue($registry->has('dummy'));
        self::assertSame($dummy, $registry->resolve('dummy'));
    }

    public function testDuplicateAliasThrowsException(): void
    {
        $registry = MiddlewareRegistry::getDefaultInstance();
        $this->expectException(InvalidArgumentException::class);
        $registry->register(new MiddlewareDefinition('two_factor', 'SomeClass'));
    }

    public function testUnresolvableThrowsException(): void
    {
        $registry = MiddlewareRegistry::getDefaultInstance();
        $this->expectException(InvalidArgumentException::class);
        $registry->resolve('non_existent_alias');
    }
}
