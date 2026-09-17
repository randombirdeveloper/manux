<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Routing\RouteCatalog;
use App\I18n\Translator;

final class RouteCacheCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'route:cache';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.route_cache_desc') ?? __('cli.route_cache_desc');
    }

    public function execute(array $args): int
    {
        $catalog = RouteCatalog::getDefaultInstance();
        $count = $catalog->compileCache();

        $msg = $this->translator?->trans('cli.route_cached', ['count' => (string)$count]) ?? __('cli.route_cached', ['count' => (string)$count]);
        echo $msg . PHP_EOL;

        return 0;
    }
}
