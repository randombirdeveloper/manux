<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\View\Theme\ThemeCompiler;

class CompileThemeCssCommand
{
    private ThemeCompiler $compiler;

    public function __construct(?ThemeCompiler $compiler = null)
    {
        $this->compiler = $compiler ?? new ThemeCompiler();
    }

    public function handle(string $theme = 'default'): int
    {
        $filePath = $this->compiler->compileThemeCss($theme);
        echo __('theme.compiled_success') . ": {$filePath}" . PHP_EOL;
        return 0;
    }
}

