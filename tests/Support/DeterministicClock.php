<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Shared\Domain\Clock\ClockInterface;
use DateTimeImmutable;

final class DeterministicClock implements ClockInterface
{
    private DateTimeImmutable $currentTime;

    public function __construct(DateTimeImmutable|int|string|null $initialTime = null)
    {
        if ($initialTime instanceof DateTimeImmutable) {
            $this->currentTime = $initialTime;
        } elseif (is_int($initialTime)) {
            $this->currentTime = (new DateTimeImmutable())->setTimestamp($initialTime);
        } elseif (is_string($initialTime)) {
            $this->currentTime = new DateTimeImmutable($initialTime);
        } else {
            $this->currentTime = new DateTimeImmutable();
        }
    }

    public function now(): DateTimeImmutable
    {
        return $this->currentTime;
    }

    public function getTimestamp(): int
    {
        return $this->currentTime->getTimestamp();
    }

    public function setNow(DateTimeImmutable|int|string $time): void
    {
        if ($time instanceof DateTimeImmutable) {
            $this->currentTime = $time;
        } elseif (is_int($time)) {
            $this->currentTime = (new DateTimeImmutable())->setTimestamp($time);
        } else {
            $this->currentTime = new DateTimeImmutable($time);
        }
    }

    public function advance(int $seconds): void
    {
        $this->currentTime = $this->currentTime->modify("+{$seconds} seconds");
    }

    public function dateTime(string $format = 'Y-m-d H:i:s'): string
    {
        return $this->currentTime->format($format);
    }
}
