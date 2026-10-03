<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Privacy\DataExportService;

final class PrivacyExportCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null,
        private readonly ?DataExportService $exportService = null
    ) {
    }

    public function getName(): string
    {
        return 'privacy:export';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('privacy.cli.export_desc') ?? __('privacy.cli.export_desc');
    }

    public function execute(array $args): int
    {
        $userId = null;
        $outputPath = null;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--user=')) {
                $userId = (int)substr($arg, 7);
            } elseif (str_starts_with($arg, '--output=')) {
                $outputPath = substr($arg, 9);
            } elseif (is_numeric($arg) && $userId === null) {
                $userId = (int)$arg;
            }
        }

        if ($userId === null || $userId <= 0) {
            echo ($this->translator?->trans('privacy.export_failed') ?? __('privacy.export_failed')) . PHP_EOL;
            return 1;
        }

        $service = $this->exportService ?? new DataExportService();
        $json = $service->toJson($userId);

        if ($outputPath !== null) {
            $dir = dirname($outputPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            file_put_contents($outputPath, $json . PHP_EOL);
            $msg = $this->translator?->trans('privacy.cli.export_written', ['path' => $outputPath])
                ?? __('privacy.cli.export_written', ['path' => $outputPath]);
            echo $msg . PHP_EOL;
        } else {
            echo $json . PHP_EOL;
        }

        return 0;
    }
}
