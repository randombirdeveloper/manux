<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\View\Theme\ThemeCompiler;

class CompileThemeCssCommand implements CommandInterface
{
    private ThemeCompiler $compiler;

    public function __construct(?ThemeCompiler $compiler = null)
    {
        $this->compiler = $compiler ?? new ThemeCompiler();
    }

    public function getName(): string
    {
        return 'theme:compile';
    }

    public function getDescription(): string
    {
        return __('cli.compile_theme_desc');
    }

    public function execute(array $args): int
    {
        $theme = $args[0] ?? 'default';
        return $this->handle($theme);
    }

    public function handle(string $theme = 'default'): int
    {
        $filePath = $this->compiler->compileThemeCss($theme);
        echo __('theme.compiled_success') . ": {$filePath}" . PHP_EOL;
        return 0;
    }
}

