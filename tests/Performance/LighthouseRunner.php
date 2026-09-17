<?php

declare(strict_types=1);

namespace Tests\Performance;

final class LighthouseRunner
{
    public function computeMedian(array $runs): array
    {
        if (empty($runs)) {
            return [
                'performance' => 0.0,
                'accessibility' => 0.0,
                'best_practices' => 0.0,
                'seo' => 0.0,
                'fcp_ms' => 0.0,
                'lcp_ms' => 0.0,
                'cls' => 0.0,
                'tbt_ms' => 0.0,
            ];
        }

        $keys = ['performance', 'accessibility', 'best_practices', 'seo', 'fcp_ms', 'lcp_ms', 'cls', 'tbt_ms'];
        $medianValues = [];

        foreach ($keys as $key) {
            $values = [];
            foreach ($runs as $run) {
                if (isset($run[$key]) && is_numeric($run[$key])) {
                    $values[] = (float)$run[$key];
                }
            }
            sort($values);
            $count = count($values);
            if ($count === 0) {
                $medianValues[$key] = 0.0;
            } elseif ($count % 2 === 1) {
                $medianValues[$key] = $values[(int)floor($count / 2)];
            } else {
                $medianValues[$key] = ($values[($count / 2) - 1] + $values[$count / 2]) / 2.0;
            }
        }

        return $medianValues;
    }

    public function validateAgainstThresholds(array $medianMetrics, array $thresholds): array
    {
        $violations = [];

        if (isset($thresholds['min_performance']) && $medianMetrics['performance'] < $thresholds['min_performance']) {
            $violations['performance'] = [
                'expected' => $thresholds['min_performance'],
                'actual' => $medianMetrics['performance'],
            ];
        }

        if (isset($thresholds['min_seo']) && $medianMetrics['seo'] < $thresholds['min_seo']) {
            $violations['seo'] = [
                'expected' => $thresholds['min_seo'],
                'actual' => $medianMetrics['seo'],
            ];
        }

        if (isset($thresholds['max_lcp_ms']) && $medianMetrics['lcp_ms'] > $thresholds['max_lcp_ms']) {
            $violations['lcp_ms'] = [
                'expected' => $thresholds['max_lcp_ms'],
                'actual' => $medianMetrics['lcp_ms'],
            ];
        }

        if (isset($thresholds['max_cls']) && $medianMetrics['cls'] > $thresholds['max_cls']) {
            $violations['cls'] = [
                'expected' => $thresholds['max_cls'],
                'actual' => $medianMetrics['cls'],
            ];
        }

        if (isset($thresholds['max_tbt_ms']) && $medianMetrics['tbt_ms'] > $thresholds['max_tbt_ms']) {
            $violations['tbt_ms'] = [
                'expected' => $thresholds['max_tbt_ms'],
                'actual' => $medianMetrics['tbt_ms'],
            ];
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
        ];
    }
}
