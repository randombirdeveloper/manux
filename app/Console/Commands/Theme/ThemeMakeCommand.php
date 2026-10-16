<?php

declare(strict_types=1);

namespace App\Console\Commands\Theme;

use App\Console\CommandInterface;
use App\Console\Commands\Extension\ExtensionMakeCommand;
use App\I18n\Translator;

final class ThemeMakeCommand implements CommandInterface
{
    public function __construct(private readonly Translator $translator)
    {
    }

    public function getName(): string
    {
        return 'theme:make';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.theme_make_desc');
    }

    public function execute(array $args): int
    {
        $arguments = array_values($args);
        $arguments[] = '--type=theme';
        return (new ExtensionMakeCommand())->execute($arguments);
    }
}
