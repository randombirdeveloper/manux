<?php

declare(strict_types=1);

namespace App\Security;

interface RateLimiterInterface
{
    public function tooManyAttempts(string $key, int $maxAttempts): bool;
    public function hit(string $key, int $decaySeconds = 60): int;
    public function attempts(string $key): int;
    public function resetAttempts(string $key): bool;
    public function availableIn(string $key, int $decaySeconds = 60): int;
}
