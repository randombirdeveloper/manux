<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Routing\RouteCatalog;
use App\I18n\Translator;

final class RouteClearCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'route:clear';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.route_clear_desc') ?? __('cli.route_clear_desc');
    }

    public function execute(array $args): int
    {
        RouteCatalog::clearCache();

        $msg = $this->translator?->trans('cli.route_cleared') ?? __('cli.route_cleared');
        echo $msg . PHP_EOL;

        return 0;
    }
}
