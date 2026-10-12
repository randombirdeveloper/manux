<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Inventory\CodeMetricsAnalyzer;
use App\Console\CommandInterface;
use App\I18n\Translator;

final class InventoryCodeMetricsCommand implements CommandInterface
{
    public function __construct(
        private readonly string $rootDir,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'inventory:code-metrics';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.inventory_metrics_desc') ?? __('debug.cli.inventory_metrics_desc');
    }

    public function execute(array $args): int
    {
        $title = $this->translator?->trans('debug.cli.inventory_metrics_title') ?? __('debug.cli.inventory_metrics_title');
        echo $title . PHP_EOL;

        $analyzer = new CodeMetricsAnalyzer($this->rootDir, 300);
        $result = $analyzer->analyze();

        $backlogMsg = $this->translator?->trans('debug.cli.backlog_files_count', ['count' => (string)$result['backlog_count']])
            ?? __('debug.cli.backlog_files_count', ['count' => (string)$result['backlog_count']]);
        echo $backlogMsg . PHP_EOL;

        $exportPath = $this->rootDir . '/docs/inventory/file_line_count_backlog.json';
        $exportDir = dirname($exportPath);
        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }
        file_put_contents(
            $exportPath,
            json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL
        );

        if (in_array('--json', $args, true)) {
            echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
        }

        return 0;
    }
}
