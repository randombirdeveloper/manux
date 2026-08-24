<?php

declare(strict_types=1);

namespace App\Domain\Events;

use Psr\EventDispatcher\StoppableEventInterface;

interface DomainEventInterface extends StoppableEventInterface
{
    public function getEventName(): string;
    public function getOccurredOn(): \DateTimeImmutable;
}

