<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface EndpointResolverInterface
{
    public function url(string $key, array $params = []): string;

    public function resolve(string $key, array $params = []): string;

    public function manifest(): array;
}
