<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Event\TestRunner\ExecutionFinished;
use PHPUnit\Event\TestRunner\ExecutionFinishedSubscriber;

final class TestExecutionFinishedSubscriber implements ExecutionFinishedSubscriber
{
    public function __construct(private readonly TestDatabaseLifecycle $lifecycle)
    {
    }

    public function notify(ExecutionFinished $event): void
    {
        $this->lifecycle->clean();
    }
}
