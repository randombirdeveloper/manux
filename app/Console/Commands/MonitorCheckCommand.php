<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\I18n\Translator;
use App\Logging\Logger;
use App\Monitoring\AlertEvaluator;

class MonitorCheckCommand implements CommandInterface
{
    private AlertEvaluator $evaluator;
    private Translator $translator;

    public function __construct(
        ?AlertEvaluator $evaluator = null,
        ?Translator $translator = null,
        ?Connection $connection = null
    ) {
        $this->translator = $translator ?? new Translator();
        $this->evaluator = $evaluator ?? new AlertEvaluator($this->translator, new Logger(), $connection);
    }

    public function getName(): string
    {
        return 'monitor:check';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.monitor_check_desc');
    }

    public function execute(array $args): int
    {
        $tenantId = null;
        $json = false;
        $strict = false;

        foreach ($args as $key => $value) {
            $arg = is_string($key) ? $key : (is_string($value) ? $value : '');
            if (str_starts_with($arg, '--tenant=')) {
                $tenantId = substr($arg, 9);
            } elseif ($key === '--tenant') {
                $tenantId = (string)$value;
            } elseif ($arg === '--json' || $key === '--json') {
                $json = true;
            } elseif ($arg === '--strict' || $key === '--strict') {
                $strict = true;
            }
        }

        $result = $this->evaluator->evaluate($tenantId);

        if ($json) {
            echo (string)json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
            return $result['status'] === 'critical' || ($strict && $result['status'] === 'warning') ? 1 : 0;
        }

        $statusColor = match ($result['status']) {
            'healthy' => 'OK',
            'warning' => 'WARNING',
            'critical' => 'CRITICAL',
            default => 'UNKNOWN',
        };

        echo $this->translator->trans('cli.output_line', [
            'prefix' => $statusColor,
            'message' => $this->translator->trans('cli.monitor_status_line', [
                'status' => $result['status'],
                'alerts' => (string)count($result['alerts']),
            ]),
        ]) . PHP_EOL;

        foreach ($result['alerts'] as $alert) {
            echo sprintf(
                "  - [%s] %s (%s: %s, %s: %s)\n",
                strtoupper((string)$alert['severity']),
                (string)$alert['message'],
                $this->translator->trans('cli.monitor_current_value'),
                (string)$alert['current_value'],
                $this->translator->trans('cli.monitor_threshold'),
                (string)$alert['threshold']
            );
        }

        $metrics = $result['metrics'];
        echo "\n" . $this->translator->trans('cli.monitor_metrics_summary') . "\n";
        echo sprintf("  - %s: %d\n", $this->translator->trans('cli.monitor_total_requests'), $metrics['total_requests']);
        echo sprintf("  - %s: %.2f%%\n", $this->translator->trans('cli.monitor_error_rate'), $metrics['error_rate_percent']);
        echo sprintf("  - %s: %.2f ms\n", $this->translator->trans('cli.monitor_web_p95'), $metrics['web_p95_ms']);
        echo sprintf("  - %s: %.2f ms\n", $this->translator->trans('cli.monitor_api_p95'), $metrics['api_p95_ms']);
        echo sprintf("  - %s: %.2f s\n", $this->translator->trans('cli.monitor_queue_lag'), $metrics['queue_lag_seconds']);
        echo sprintf("  - %s: %d\n", $this->translator->trans('cli.monitor_outbox_dead_letters'), $metrics['outbox_dead_letters']);

        return $result['status'] === 'critical' || ($strict && $result['status'] === 'warning') ? 1 : 0;
    }
}
