<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Logging\Logger;
use App\Metrics\MetricsCollector;

class AlertManager
{
    private array $rules = [];
    private array $states = [];
    private array $handlers = [];
    private array $history = [];
    private ?string $webhookUrl = null;
    private mixed $webhookClient = null;

    public function addRule(AlertRule $rule): self
    {
        $this->rules[$rule->getName()] = $rule;
        return $this;
    }

    public function getRule(string $name): ?AlertRule
    {
        return $this->rules[$name] ?? null;
    }

    public function getRules(): array
    {
        return $this->rules;
    }

    public function addHandler(callable $handler): self
    {
        $this->handlers[] = $handler;
        return $this;
    }

    public function check(): array
    {
        $evaluations = [];
        $now = time();

        foreach ($this->rules as $name => $rule) {
            $evaluation = $rule->evaluate();
            $evaluations[$name] = $evaluation;

            $state = $this->states[$name] ?? [
                'status' => 'OK',
                'last_fired_at' => 0,
                'last_resolved_at' => 0,
                'last_message' => '',
            ];

            if ($evaluation['triggered']) {
                $canFire = $state['status'] !== 'FIRING' || ($now - $state['last_fired_at']) >= $rule->getCooldownSeconds();
                if ($canFire) {
                    $state['status'] = 'FIRING';
                    $state['last_fired_at'] = $now;
                    $state['last_message'] = $evaluation['message'];
                    $this->states[$name] = $state;
                    $this->notifyHandlers($name, 'FIRING', $evaluation['message'], $rule->getSeverity());
                }
            } else {
                if ($state['status'] === 'FIRING') {
                    $state['status'] = 'OK';
                    $state['last_resolved_at'] = $now;
                    $this->states[$name] = $state;
                    $this->notifyHandlers($name, 'RESOLVED', $evaluation['message'], $rule->getSeverity());
                }
            }
        }

        return $evaluations;
    }

    public function getState(string $ruleName): ?array
    {
        return $this->states[$ruleName] ?? null;
    }

    public function getAllStates(): array
    {
        return $this->states;
    }

    public function setWebhookUrl(?string $url, ?callable $client = null): self
    {
        $this->webhookUrl = $url;
        $this->webhookClient = $client;
        return $this;
    }

    public function getWebhookUrl(): ?string
    {
        return $this->webhookUrl;
    }

    public function getHistory(): array
    {
        return $this->history;
    }

    public function clearHistory(): void
    {
        $this->history = [];
    }

    public function reset(): void
    {
        $this->states = [];
        $this->history = [];
    }

    public static function createDefault(?Logger $logger = null): self
    {
        $manager = new self();

        $manager->addRule(new AlertRule(
            'high_error_rate',
            'critical',
            function () {
                $total = MetricsCollector::getCounter('http_requests_total');
                $errors = MetricsCollector::getCounter('http_requests_errors_total');
                $threshold = 5.0;
                $rate = $total > 0 ? round(($errors / $total) * 100.0, 2) : 0.0;
                $triggered = $total >= 20 && $rate > $threshold;
                $msg = function_exists('__')
                    ? __('debug.alerts.high_error_rate', ['rate' => (string)$rate, 'threshold' => (string)$threshold])
                    : 'debug.alerts.high_error_rate';

                return [
                    'triggered' => $triggered,
                    'message' => $msg,
                    'value' => $rate,
                    'threshold' => $threshold,
                ];
            },
            300
        ));

        $manager->addRule(new AlertRule(
            'queue_lag',
            'warning',
            function () {
                $lag = MetricsCollector::getGauge('queue_lag_seconds');
                $threshold = 60.0;
                $triggered = $lag > $threshold;
                $msg = function_exists('__')
                    ? __('debug.alerts.queue_lag_high', ['lag' => (string)$lag, 'threshold' => (string)$threshold])
                    : 'debug.alerts.queue_lag_high';

                return [
                    'triggered' => $triggered,
                    'message' => $msg,
                    'value' => $lag,
                    'threshold' => $threshold,
                ];
            },
            180
        ));

        $manager->addRule(new AlertRule(
            'memory_usage',
            'warning',
            function () {
                $usageMb = round(memory_get_usage(true) / (1024 * 1024), 2);
                $threshold = 256.0;
                $triggered = $usageMb > $threshold;
                $msg = function_exists('__')
                    ? __('debug.alerts.memory_threshold_exceeded', ['usage' => (string)$usageMb, 'threshold' => (string)$threshold])
                    : 'debug.alerts.memory_threshold_exceeded';

                return [
                    'triggered' => $triggered,
                    'message' => $msg,
                    'value' => $usageMb,
                    'threshold' => $threshold,
                ];
            },
            300
        ));

        if ($logger !== null) {
            $manager->addHandler(function (string $name, string $status, string $message, string $severity) use ($logger) {
                $level = ($severity === 'critical') ? 'error' : 'warning';
                $tmpl = ($status === 'FIRING') ? 'debug.alerts.firing' : 'debug.alerts.resolved';
                $logMsg = function_exists('__')
                    ? __($tmpl, ['name' => $name, 'message' => $message])
                    : $tmpl;
                $logger->log($level, $logMsg, [
                    'alert_name' => $name,
                    'alert_status' => $status,
                    'alert_severity' => $severity,
                ]);
            });
        }

        return $manager;
    }

    private function notifyHandlers(string $name, string $status, string $message, string $severity): void
    {
        $record = [
            'name' => $name,
            'status' => $status,
            'message' => $message,
            'severity' => $severity,
            'timestamp' => time(),
        ];

        $this->history[] = $record;
        if (count($this->history) > 100) {
            array_shift($this->history);
        }

        if ($this->webhookUrl !== null) {
            if ($this->webhookClient !== null && is_callable($this->webhookClient)) {
                ($this->webhookClient)($this->webhookUrl, $record);
            } else {
                $payload = json_encode($record);
                if ($payload !== false) {
                    $context = stream_context_create([
                        'http' => [
                            'method' => 'POST',
                            'header' => "Content-Type: application/json\r\n",
                            'content' => $payload,
                            'timeout' => 3,
                        ],
                    ]);
                    @file_get_contents($this->webhookUrl, false, $context);
                }
            }
        }

        foreach ($this->handlers as $handler) {
            $handler($name, $status, $message, $severity);
        }
    }
}
