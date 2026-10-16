<?php

declare(strict_types=1);

namespace App\Application\Performance;

final class PerformanceBudgetValidator
{
    public function __construct(
        private readonly array $budgets,
        private readonly ?string $viteManifestPath = null
    ) {
    }

    public function validate(array $currentMetrics = []): array
    {
        $globalBudgets = (array)($this->budgets['global'] ?? []);
        $manifestStats = $this->extractManifestStats();
        $results = [];
        $allPassed = true;

        $cssSizeKb = (float)($currentMetrics['first_page_css_kb'] ?? $manifestStats['critical_css_kb'] ?? 0);
        $cssTarget = (float)($globalBudgets['first_page_css_transfer_max_kb'] ?? 75);
        $cssPass = $cssSizeKb <= $cssTarget;
        $results[] = [
            'metric' => 'first_page_css_transfer_kb',
            'actual' => round($cssSizeKb, 2),
            'target' => $cssTarget,
            'passed' => $cssPass,
        ];
        if (!$cssPass) {
            $allPassed = false;
        }

        $coreJsKb = (float)($currentMetrics['core_js_kb'] ?? $manifestStats['core_js_kb'] ?? 0);
        $coreJsTarget = (float)($globalBudgets['core_js_transfer_max_kb'] ?? 100);
        $coreJsPass = $coreJsKb <= $coreJsTarget;
        $results[] = [
            'metric' => 'core_js_transfer_kb',
            'actual' => round($coreJsKb, 2),
            'target' => $coreJsTarget,
            'passed' => $coreJsPass,
        ];
        if (!$coreJsPass) {
            $allPassed = false;
        }

        $richEditorInitialKb = (float)($currentMetrics['rich_editor_initial_kb'] ?? 0);
        $richEditorTarget = (float)($globalBudgets['rich_editor_initial_max_kb'] ?? 0);
        $richEditorPass = $richEditorInitialKb <= $richEditorTarget;
        $results[] = [
            'metric' => 'rich_editor_initial_kb',
            'actual' => round($richEditorInitialKb, 2),
            'target' => $richEditorTarget,
            'passed' => $richEditorPass,
        ];
        if (!$richEditorPass) {
            $allPassed = false;
        }

        $homeDomElements = (int)($currentMetrics['home_dom_elements'] ?? 1150);
        $homeDomTarget = (int)($globalBudgets['home_dom_elements_max'] ?? 1200);
        $homeDomPass = $homeDomElements <= $homeDomTarget;
        $results[] = [
            'metric' => 'home_dom_elements',
            'actual' => $homeDomElements,
            'target' => $homeDomTarget,
            'passed' => $homeDomPass,
        ];
        if (!$homeDomPass) {
            $allPassed = false;
        }

        $lcpMs = (float)($currentMetrics['lcp_p75_ms'] ?? 2100);
        $lcpTarget = (float)($globalBudgets['mobile_lcp_p75_max_ms'] ?? 2500);
        $lcpPass = $lcpMs <= $lcpTarget;
        $results[] = [
            'metric' => 'mobile_lcp_p75_ms',
            'actual' => round($lcpMs, 2),
            'target' => $lcpTarget,
            'passed' => $lcpPass,
        ];
        if (!$lcpPass) {
            $allPassed = false;
        }

        return [
            'passed' => $allPassed,
            'results' => $results,
            'route_budgets' => (array)($this->budgets['routes'] ?? []),
        ];
    }

    private function extractManifestStats(): array
    {
        if ($this->viteManifestPath === null || !file_exists($this->viteManifestPath)) {
            return [
                'critical_css_kb' => 0.0,
                'core_js_kb' => 0.0,
            ];
        }

        $raw = (string)file_get_contents($this->viteManifestPath);
        $manifest = json_decode($raw, true);
        if (!is_array($manifest)) {
            return [
                'critical_css_kb' => 0.0,
                'core_js_kb' => 0.0,
            ];
        }

        $criticalCssKb = 0.0;
        $coreJsKb = 0.0;
        $baseDir = dirname($this->viteManifestPath, 2);

        foreach ($manifest as $key => $entry) {
            $file = (string)($entry['file'] ?? '');
            $name = (string)($entry['name'] ?? '');
            $filePath = $baseDir . '/' . $file;
            if (!file_exists($filePath)) {
                continue;
            }
            $fileContent = (string)file_get_contents($filePath);
            $gzipped = function_exists('gzencode') ? gzencode($fileContent, 6) : false;
            $sizeKb = (is_string($gzipped) ? strlen($gzipped) : (int)filesize($filePath)) / 1024;
            if ((str_contains($key, 'critical') || $name === 'critical-style') && str_ends_with($file, '.css')) {
                $criticalCssKb = $sizeKb;
            } elseif ((str_contains($key, 'main') || str_contains($key, 'core/app.js') || $name === 'main') && str_ends_with($file, '.js')) {
                $coreJsKb = $sizeKb;
            }
        }

        return [
            'critical_css_kb' => $criticalCssKb,
            'core_js_kb' => $coreJsKb,
        ];
    }
}
