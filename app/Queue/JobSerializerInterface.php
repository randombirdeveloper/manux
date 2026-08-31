<?php

declare(strict_types=1);

namespace App\Queue;

interface JobSerializerInterface
{
    public function encode(Job $job): string;

    public function decode(string $payload): ?Job;
}
