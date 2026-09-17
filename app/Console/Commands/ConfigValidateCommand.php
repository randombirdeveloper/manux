<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\ConfigLoader;
use App\Core\Path;
use App\I18n\Translator;
use Throwable;

final class ConfigValidateCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'config:validate';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.config_validate_desc') ?? __('debug.cli.config_validate_desc');
    }

    public function execute(array $args): int
    {
        $title = $this->translator?->trans('debug.cli.config_validate_title') ?? __('debug.cli.config_validate_title');
        echo $title . PHP_EOL;
        echo str_repeat('-', max(20, strlen($title))) . PHP_EOL;

        $configDir = Path::config();
        $files = glob($configDir . '/*.php') ?: [];
        $errors = [];

        foreach ($files as $file) {
            $baseName = basename($file);
            try {
                $data = ConfigLoader::loadFile($file);
                if (!is_array($data)) {
                    $errors[] = [$baseName, 'Not array'];
                    $msg = $this->translator?->trans('debug.cli.config_file_invalid', ['file' => $baseName, 'reason' => 'Not array'])
                        ?? __('debug.cli.config_file_invalid', ['file' => $baseName, 'reason' => 'Not array']);
                    echo $msg . PHP_EOL;
                    continue;
                }

                $msg = $this->translator?->trans('debug.cli.config_file_valid', ['file' => $baseName])
                    ?? __('debug.cli.config_file_valid', ['file' => $baseName]);
                echo $msg . PHP_EOL;
            } catch (Throwable $e) {
                $errors[] = [$baseName, $e->getMessage()];
                $msg = $this->translator?->trans('debug.cli.config_file_invalid', ['file' => $baseName, 'reason' => $e->getMessage()])
                    ?? __('debug.cli.config_file_invalid', ['file' => $baseName, 'reason' => $e->getMessage()]);
                echo $msg . PHP_EOL;
            }
        }

        echo str_repeat('-', max(20, strlen($title))) . PHP_EOL;

        if (empty($errors)) {
            $okMsg = $this->translator?->trans('debug.cli.config_validate_ok') ?? __('debug.cli.config_validate_ok');
            echo $okMsg . PHP_EOL;
            return 0;
        }

        $errorMsg = $this->translator?->trans('debug.cli.config_validate_errors', ['count' => (string)count($errors)])
            ?? __('debug.cli.config_validate_errors', ['count' => (string)count($errors)]);
        echo $errorMsg . PHP_EOL;
        return 1;
    }
}
