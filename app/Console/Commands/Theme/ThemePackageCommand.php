<?php

declare(strict_types=1);

namespace App\Console\Commands\Theme;

use App\Console\CommandInterface;
use App\Console\Commands\Extension\ExtensionPackageCommand;
use App\I18n\Translator;

final class ThemePackageCommand implements CommandInterface
{
    public function __construct(private readonly Translator $translator)
    {
    }

    public function getName(): string
    {
        return 'theme:package';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.theme_package_desc');
    }

    public function execute(array $args): int
    {
        $slug = '';
        $targetIndex = null;
        foreach ($args as $index => $arg) {
            $value = trim((string)$arg);
            if ($slug === '' && !str_starts_with($value, '-')) {
                $slug = preg_replace('/^theme_/', '', $value) ?? '';
                $targetIndex = $index;
            }
        }
        if ($slug === '' || (new ThemeValidateCommand($this->translator))->execute([$slug]) !== 0) {
            return 1;
        }
        if ($targetIndex !== null && !str_starts_with((string)$args[$targetIndex], 'theme_')) {
            $args[$targetIndex] = 'theme_' . $args[$targetIndex];
        }
        return (new ExtensionPackageCommand())->execute($args);
    }
}
