<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Modules\Discovery\Application\Port\FeedSourceInterface;

class FeedSourceRegistry
{
    private array $sources = [];

    public function register(FeedSourceInterface $source): void
    {
        $this->sources[$source->getSourceKey()] = $source;
    }

    public function get(string $key): ?FeedSourceInterface
    {
        return $this->sources[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return isset($this->sources[$key]) && $this->sources[$key]->isAvailable();
    }

    public function getAvailableSources(): array
    {
        $available = [];
        foreach ($this->sources as $key => $source) {
            if ($source->isAvailable()) {
                $available[$key] = $source;
            }
        }
        return $available;
    }
}
