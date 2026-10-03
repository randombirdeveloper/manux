<?php

declare(strict_types=1);

namespace Tests\Contract;

use App\Core\Routing\ApiLifecycleSchedule;
use App\Core\Routing\RouteCatalog;
use App\Core\Routing\RouteScope;
use PHPUnit\Framework\TestCase;

final class ApiV1ContractTest extends TestCase
{
    public function testApiLifecycleScheduleContract(): void
    {
        self::assertTrue(ApiLifecycleSchedule::isDeprecated('v1'));
        self::assertNotNull(ApiLifecycleSchedule::getDeprecationHeader('v1'));
        self::assertNotNull(ApiLifecycleSchedule::getSunsetHeader('v1'));
        self::assertNotNull(ApiLifecycleSchedule::getSuccessorLink('v1'));

        self::assertSame('v1', ApiLifecycleSchedule::extractVersionFromUri('/api/v1/threads'));
        self::assertSame('v2', ApiLifecycleSchedule::extractVersionFromUri('/api/v2/posts'));
        self::assertSame('v3', ApiLifecycleSchedule::extractVersionFromUri('/api/v3/users'));
        self::assertNull(ApiLifecycleSchedule::extractVersionFromUri('/web/threads'));
    }

    public function testAllApiV1RoutesConformToContract(): void
    {
        $catalog = RouteCatalog::getDefaultInstance();
        $catalog->ensureLoaded();

        $apiRoutes = $catalog->forScope(RouteScope::API);
        self::assertNotEmpty($apiRoutes);

        foreach ($apiRoutes as $route) {
            self::assertNotEmpty($route->getName());
            self::assertNotEmpty($route->getMethods());

            $responses = $route->getResponses();
            self::assertIsArray($responses);
        }
    }
}
