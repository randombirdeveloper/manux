<?php

declare(strict_types=1);

namespace App\Console;

use App\I18n\Translator;

class Kernel
{
    private array $commands = [];
    private Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    public function handle(array $argv): int
    {
        $commandName = $argv[1] ?? 'help';

        $title = $this->translator->trans('cli.title');
        $executedMessage = $this->translator->trans('cli.command_executed', ['command' => $commandName]);

        echo "{$title}\n";
        echo "{$executedMessage}\n";

        return 0;
    }

    public function getTranslator(): Translator
    {
        return $this->translator;
    }
}
