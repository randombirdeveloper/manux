<?php

declare(strict_types=1);

namespace App\Cache;

use Psr\SimpleCache\CacheInterface;

final class HybridCacheWarmer
{
    public function warmup(
        array $keys,
        ?callable $loader,
        CacheInterface $persistentL2,
        HybridMemoryL1Store $l1,
        callable $setCallback
    ): int {
        if (empty($keys)) {
            return 0;
        }

        if ($loader !== null) {
            $items = $loader($keys);
            if (is_array($items) || $items instanceof \Traversable) {
                $count = 0;
                foreach ($items as $k => $v) {
                    $setCallback((string)$k, $v);
                    $count++;
                }
                return $count;
            }
            return 0;
        }

        $fetched = $persistentL2->getMultiple($keys);
        $warmed = 0;
        foreach ($fetched as $k => $v) {
            if ($v !== null) {
                $rem = $persistentL2 instanceof TtlAwareAdapterInterface ? ($persistentL2->getRemainingTtl((string)$k) ?? 0) : 0;
                $l1->store((string)$k, $v, $rem);
                $warmed++;
            }
        }

        return $warmed;
    }
}
