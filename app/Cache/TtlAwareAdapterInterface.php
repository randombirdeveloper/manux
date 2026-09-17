<?php

declare(strict_types=1);

namespace App\Cache;

interface TtlAwareAdapterInterface
{
    public function getRemainingTtl(string $key): ?int;
}
