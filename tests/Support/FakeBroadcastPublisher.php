<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\BroadcastPublisherInterface;

final class FakeBroadcastPublisher implements BroadcastPublisherInterface
{
    public array $published = [];

    private bool $enabled = true;
    private bool $shouldFail = false;

    public function __construct(bool $enabled = true)
    {
        $this->enabled = $enabled;
    }

    public function publish(string $topic, array $data): bool
    {
        if ($this->shouldFail) {
            return false;
        }

        $this->published[] = [
            'topic' => $topic,
            'data' => $data,
        ];

        return true;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): self
    {
        $this->enabled = $enabled;
        return $this;
    }

    public function setShouldFail(bool $shouldFail): self
    {
        $this->shouldFail = $shouldFail;
        return $this;
    }

    public function count(): int
    {
        return count($this->published);
    }
}
