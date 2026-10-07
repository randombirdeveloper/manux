<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Plugins\Contracts\ScheduledTaskContributorInterface;
use App\Plugins\Registry\ScheduledTaskRegistry;
use PHPUnit\Framework\TestCase;

final class ScheduledTaskRegistryTest extends TestCase
{
    private ScheduledTaskRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = new ScheduledTaskRegistry();
    }

    public function testRegisterAndRunActiveTasks(): void
    {
        $executed = false;
        $this->registry->registerTask('sample-plugin', 'test_task', function () use (&$executed): string {
            $executed = true;
            return 'done';
        });

        $tasks = $this->registry->getTasks();
        self::assertCount(1, $tasks);
        self::assertArrayHasKey('sample-plugin.test_task', $tasks);

        $results = $this->registry->runActiveTasks();
        self::assertTrue($executed);
        self::assertSame('success', $results['sample-plugin.test_task']['status']);
    }

    public function testCollectFromPlugins(): void
    {
        $plugin = new class () implements ScheduledTaskContributorInterface {
            public function getSlug(): string
            {
                return 'mock-plugin';
            }

            public function getScheduledTasks(): array
            {
                return [
                    'periodic_cleanup' => [
                        'expression' => '0 * * * *',
                        'handler' => fn () => true,
                    ],
                ];
            }
        };

        $this->registry->collectFromPlugins([$plugin]);
        $tasks = $this->registry->getTasks();

        self::assertCount(1, $tasks);
        self::assertArrayHasKey('mock-plugin.periodic_cleanup', $tasks);
    }
}
