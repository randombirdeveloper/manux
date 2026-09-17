<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Container;
use App\I18n\Translator;

final class ContainerCacheCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Container $container = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'container:cache';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.container_cache_desc') ?? __('cli.container_cache_desc');
    }

    public function execute(array $args): int
    {
        $container = $this->container ?? Container::getInstance();
        $count = $container->compileCache();

        $msg = $this->translator?->trans('cli.container_cached', ['count' => (string)$count])
            ?? __('cli.container_cached', ['count' => (string)$count]);
        echo $msg . PHP_EOL;

        return 0;
    }
}
