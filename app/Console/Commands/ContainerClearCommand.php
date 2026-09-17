<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Container;
use App\I18n\Translator;

final class ContainerClearCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'container:clear';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.container_clear_desc') ?? __('cli.container_clear_desc');
    }

    public function execute(array $args): int
    {
        Container::clearCache();

        $msg = $this->translator?->trans('cli.container_cache_cleared')
            ?? __('cli.container_cache_cleared');
        echo $msg . PHP_EOL;

        return 0;
    }
}
