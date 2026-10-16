<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use App\Adapters\Extension\AppInstallerRegistryFactory;
use App\Core\Container;
use App\Plugins\Registry\ScheduledTaskRegistry;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use Framework\Contracts\Extension\ScheduleContributorInterface;
use PHPUnit\Framework\TestCase;

final class ScheduleContributionIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        ScheduledTaskRegistry::setInstance(new ScheduledTaskRegistry());
    }

    protected function tearDown(): void
    {
        ScheduledTaskRegistry::setInstance(null);
    }

    public function testScheduleContributionIsInstalledAndRemovedByExtensionOwner(): void
    {
        $provider = new class () implements ExtensionProviderInterface, ScheduleContributorInterface {
            public function register(RegistrationContext $context): void
            {
            }

            public function boot(RuntimeContext $context): void
            {
            }

            public function schedules(): array
            {
                return [
                    'synchronize' => [
                        'expression' => '*/5 * * * *',
                        'handler' => static fn (): string => 'done',
                    ],
                ];
            }
        };

        $installerRegistry = (new AppInstallerRegistryFactory())->createRegistry(new Container());
        $installerRegistry->installAll('sample_extension', $provider);

        $taskRegistry = ScheduledTaskRegistry::getInstance();
        self::assertNotNull($taskRegistry->getTask('sample_extension.synchronize'));

        $installerRegistry->uninstallAll('sample_extension');
        self::assertNull($taskRegistry->getTask('sample_extension.synchronize'));
    }
}
