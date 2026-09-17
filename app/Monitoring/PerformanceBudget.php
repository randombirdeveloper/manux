<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Metrics\MetricsCollector;

final class PerformanceBudget
{
    private array $budgets;
    private array $violations = [];

    public function __construct(array $budgets = [])
    {
        $adminPrefix = '/' . trim(function_exists('admin_prefix') ? admin_prefix() : (function_exists('route_path') ? route_path('admin.dashboard') : (function_exists('admin_dir') ? admin_dir() : 'admin')), '/') . '/';
        $this->budgets = !empty($budgets) ? $budgets : [
            '/api/' => 200.0,
            $adminPrefix => 500.0,
            '/' => 1000.0,
        ];
    }

    public function setBudget(string $prefix, float $maxDurationMs): self
    {
        $this->budgets[$prefix] = $maxDurationMs;
        return $this;
    }

    public function getBudget(string $path): float
    {
        $bestMatch = '/';
        $bestMatchLength = 0;

        foreach ($this->budgets as $prefix => $budget) {
            if (str_starts_with($path, $prefix) && strlen($prefix) > $bestMatchLength) {
                $bestMatch = $prefix;
                $bestMatchLength = strlen($prefix);
            }
        }

        return $this->budgets[$bestMatch] ?? 1000.0;
    }

    public function check(string $path, float $durationMs): bool
    {
        $budget = $this->getBudget($path);
        if ($durationMs > $budget) {
            $this->violations[] = [
                'path' => $path,
                'duration' => $durationMs,
                'budget' => $budget,
                'timestamp' => time(),
            ];

            MetricsCollector::incrementCounter('performance_budget_exceeded', 1, [
                'path' => $path,
            ]);

            return false;
        }

        return true;
    }

    public function getViolations(): array
    {
        return $this->violations;
    }

    public function clearViolations(): void
    {
        $this->violations = [];
    }
}
