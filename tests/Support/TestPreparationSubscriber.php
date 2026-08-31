<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;

final class TestPreparationSubscriber implements PreparationStartedSubscriber
{
    public function __construct(private readonly TestDatabaseLifecycle $lifecycle)
    {
    }

    public function notify(PreparationStarted $event): void
    {
        $this->lifecycle->reset();
    }
}
