<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\ConfigLoader;
use App\I18n\Translator;

final class ConfigClearCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'config:clear';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.config_clear_desc') ?? __('cli.config_clear_desc');
    }

    public function execute(array $args): int
    {
        ConfigLoader::clearCache();

        $msg = $this->translator?->trans('cli.config_cleared') ?? __('cli.config_cleared');
        echo $msg . PHP_EOL;

        return 0;
    }
}
