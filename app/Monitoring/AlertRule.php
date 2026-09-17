<?php

declare(strict_types=1);

namespace App\Monitoring;

class AlertRule
{
    private \Closure $evaluator;

    public function __construct(
        private string $name,
        private string $severity,
        callable $evaluator,
        private int $cooldownSeconds = 300
    ) {
        $this->evaluator = $evaluator instanceof \Closure ? $evaluator : \Closure::fromCallable($evaluator);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSeverity(): string
    {
        return $this->severity;
    }

    public function getCooldownSeconds(): int
    {
        return $this->cooldownSeconds;
    }

    public function evaluate(): array
    {
        $evaluator = $this->evaluator;
        $result = $evaluator();

        return [
            'name' => $this->name,
            'severity' => $this->severity,
            'triggered' => !empty($result['triggered']),
            'message' => (string)($result['message'] ?? ''),
            'value' => $result['value'] ?? 0,
            'threshold' => $result['threshold'] ?? 0,
        ];
    }
}
