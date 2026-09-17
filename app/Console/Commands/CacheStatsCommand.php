<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Cache\HybridCacheManager;
use App\Console\CommandInterface;
use App\Core\Container;
use App\I18n\Translator;
use Psr\SimpleCache\CacheInterface;

final class CacheStatsCommand implements CommandInterface
{
    public function __construct(
        private readonly ?CacheInterface $cache = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'cache:stats';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.cache_stats_desc') ?? __('debug.cli.cache_stats_desc');
    }

    public function execute(array $args): int
    {
        $targetCache = $this->cache;
        if ($targetCache === null) {
            $container = Container::getInstance();
            $targetCache = $container->has(CacheInterface::class)
                ? $container->get(CacheInterface::class)
                : new HybridCacheManager();
        }

        $title = $this->translator?->trans('debug.cli.cache_stats_title') ?? __('debug.cli.cache_stats_title');
        echo $title . PHP_EOL;

        $stats = ($targetCache instanceof HybridCacheManager)
            ? $targetCache->getStats()
            : [
                'hits' => 0,
                'misses' => 0,
                'l1_hits' => 0,
                'l2_hits' => 0,
                'l1_count' => 0,
                'hit_ratio_percent' => 0.0,
            ];

        $colHits = $this->translator?->trans('debug.toolbar.cache_hits') ?? __('debug.toolbar.cache_hits');
        $colMisses = $this->translator?->trans('debug.toolbar.cache_misses') ?? __('debug.toolbar.cache_misses');
        $colRatio = $this->translator?->trans('debug.cli.hit_ratio') ?? __('debug.cli.hit_ratio');
        $colItems = $this->translator?->trans('debug.cli.items_count') ?? __('debug.cli.items_count');

        $line1 = sprintf('%-20s: %s', $colHits, (string)$stats['hits']);
        $line2 = sprintf('%-20s: %s', $colMisses, (string)$stats['misses']);
        $line3 = sprintf('%-20s: %s%%', $colRatio, (string)$stats['hit_ratio_percent']);
        $line4 = sprintf('%-20s: %s', $colItems, (string)$stats['l1_count']);

        echo $line1 . PHP_EOL;
        echo $line2 . PHP_EOL;
        echo $line3 . PHP_EOL;
        echo $line4 . PHP_EOL;

        return 0;
    }
}
