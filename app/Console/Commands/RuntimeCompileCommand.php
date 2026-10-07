<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;
use Framework\Engine\Compiler\RuntimeCompiler;
use Throwable;

final class RuntimeCompileCommand implements CommandInterface
{
    private RuntimeCompiler $compiler;
    private Translator $translator;

    public function __construct(
        RuntimeCompiler $compiler,
        Translator $translator
    ) {
        $this->compiler = $compiler;
        $this->translator = $translator;
    }

    public function getName(): string
    {
        return 'runtime:compile';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.runtime_compile_desc');
    }

    public function execute(array $args): int
    {
        $buildId = '';
        foreach ($args as $arg) {
            if (str_starts_with($arg, '--build-id=')) {
                $buildId = substr($arg, 11);
            }
        }

        try {
            $snapshots = $this->compiler->compileAllScopes($buildId);
            $finalBuildId = reset($snapshots)->getBuildId();
            echo $this->translator->trans('cli.runtime_compile_success', ['build_id' => $finalBuildId]) . PHP_EOL;
            return 0;
        } catch (Throwable $e) {
            echo $this->translator->trans('cli.command_failed', ['error' => $e->getMessage()]) . PHP_EOL;
            return 1;
        }
    }
}
