<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Performance\PerformanceBudgetValidator;
use App\Console\CommandInterface;
use App\Core\FileLoader;
use App\I18n\Translator;

final class PerformanceBudgetCheckCommand implements CommandInterface
{
    public function __construct(
        private readonly string $rootDir,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'performance:budget-check';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.perf_budget_desc') ?? __('debug.cli.perf_budget_desc');
    }

    public function execute(array $args): int
    {
        $title = $this->translator?->trans('debug.cli.perf_budget_title') ?? __('debug.cli.perf_budget_title');
        echo $title . PHP_EOL;

        $budgets = (array)FileLoader::load('config/performance_budgets.php');
        $viteManifest = $this->rootDir . '/public/build/.vite/manifest.json';

        $validator = new PerformanceBudgetValidator($budgets, $viteManifest);
        $result = $validator->validate();

        foreach ($result['results'] as $item) {
            $metric = (string)$item['metric'];
            $actual = (string)$item['actual'];
            $target = (string)$item['target'];

            if ($item['passed']) {
                $msg = $this->translator?->trans('debug.cli.perf_budget_pass', ['metric' => $metric, 'actual' => $actual, 'target' => $target])
                    ?? __("debug.cli.perf_budget_pass", ['metric' => $metric, 'actual' => $actual, 'target' => $target]);
                echo $msg . PHP_EOL;
            } else {
                $msg = $this->translator?->trans('debug.cli.perf_budget_fail', ['metric' => $metric, 'actual' => $actual, 'target' => $target])
                    ?? __("debug.cli.perf_budget_fail", ['metric' => $metric, 'actual' => $actual, 'target' => $target]);
                echo $msg . PHP_EOL;
            }
        }

        $exportPath = $this->rootDir . '/docs/performance/route_performance_budgets.json';
        $exportDir = dirname($exportPath);
        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }
        file_put_contents(
            $exportPath,
            json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL
        );

        return $result['passed'] ? 0 : 1;
    }
}
