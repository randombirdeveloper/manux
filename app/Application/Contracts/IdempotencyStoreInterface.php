<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface IdempotencyStoreInterface
{
    public function get(string $scopedKey): ?array;

    public function reserve(string $scopedKey, string $fingerprint, int $ttl): bool;

    public function complete(string $scopedKey, array $responseData, int $ttl): void;

    public function fail(string $scopedKey): void;
}
