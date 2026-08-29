<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface WebPushDeliveryInterface
{
    public function send(string $endpoint, array $keys, array $payload): bool;
}
