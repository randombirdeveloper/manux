<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\ConfigLoader;
use App\I18n\Translator;

final class ConfigCacheCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'config:cache';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.config_cache_desc') ?? __('cli.config_cache_desc');
    }

    public function execute(array $args): int
    {
        $count = ConfigLoader::compileCache();

        $msg = $this->translator?->trans('cli.config_cached', ['count' => (string)$count]) ?? __('cli.config_cached', ['count' => (string)$count]);
        echo $msg . PHP_EOL;

        return 0;
    }
}
