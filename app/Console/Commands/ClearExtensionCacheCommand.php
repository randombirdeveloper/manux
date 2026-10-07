<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;
use Framework\Engine\SnapshotCacheService;

final class ClearExtensionCacheCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null,
        private readonly ?SnapshotCacheService $cacheService = null
    ) {
    }

    public function getName(): string
    {
        return 'extension:cache:clear';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.extension_cache_clear_desc') ?? __('cli.extension_cache_clear_desc');
    }

    public function execute(array $args): int
    {
        $cache = $this->cacheService ?? new SnapshotCacheService();
        $cache->clearCache();

        $msg = $this->translator?->trans('cli.extension_cache_cleared') ?? __('cli.extension_cache_cleared');
        echo $msg . PHP_EOL;

        return 0;
    }
}
