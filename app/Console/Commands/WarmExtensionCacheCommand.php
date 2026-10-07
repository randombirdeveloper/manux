<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Adapters\AppBootCoordinator;
use App\Console\CommandInterface;
use App\Core\Container;
use App\I18n\Translator;
use Framework\Engine\SnapshotCacheService;

final class WarmExtensionCacheCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null,
        private readonly ?SnapshotCacheService $cacheService = null
    ) {
    }

    public function getName(): string
    {
        return 'extension:cache:warm';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.extension_cache_warm_desc') ?? __('cli.extension_cache_warm_desc');
    }

    public function execute(array $args): int
    {
        $container = Container::getInstance();
        $bootCoordinator = new AppBootCoordinator();
        $snapshot = $bootCoordinator->boot($container);

        $cache = $this->cacheService ?? new SnapshotCacheService();
        $cache->saveSnapshot($snapshot);

        $msg = $this->translator?->trans('cli.extension_cache_warmed', [
            'count' => (string)count($snapshot->getActiveExtensionIds()),
            'revision' => (string)$snapshot->getRevision(),
        ]) ?? __('cli.extension_cache_warmed', [
            'count' => (string)count($snapshot->getActiveExtensionIds()),
            'revision' => (string)$snapshot->getRevision(),
        ]);

        echo $msg . PHP_EOL;

        return 0;
    }
}
