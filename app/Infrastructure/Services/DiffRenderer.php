<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\DiffRendererInterface;

final class DiffRenderer implements DiffRendererInterface
{
    public function renderLineDiff(string $oldText, string $newText): string
    {
        return $this->renderInlineDiff($oldText, $newText);
    }

    public function renderWordDiff(string $oldText, string $newText): string
    {
        return $this->renderInlineDiff($oldText, $newText);
    }

    public function renderInlineDiff(string $oldText, string $newText): string
    {
        $oldLines = explode("\n", str_replace(["\r\n", "\r"], "\n", $oldText));
        $newLines = explode("\n", str_replace(["\r\n", "\r"], "\n", $newText));

        $matrix = $this->computeLcsMatrix($oldLines, $newLines);
        $diff = $this->buildDiff($matrix, $oldLines, $newLines, count($oldLines), count($newLines));

        $html = "<div class='diff-container font-mono text-xs rounded-xl overflow-hidden border border-dark-border bg-dark-bg/80 leading-relaxed'>";

        foreach ($diff as $item) {
            $type = $item['type'];
            $line = htmlspecialchars($item['line'], ENT_QUOTES, 'UTF-8');
            $lineContent = $line === '' ? '&nbsp;' : $line;

            if ($type === 'added') {
                $html .= "<div class='diff-line diff-added flex items-start bg-emerald-500/15 text-emerald-300 border-l-4 border-emerald-500 px-3 py-1'>";
                $html .= "<span class='diff-sign select-none w-6 font-bold text-emerald-400'>+</span>";
                $html .= "<span class='diff-text flex-1 whitespace-pre-wrap break-all'>{$lineContent}</span>";
                $html .= "</div>";
            } elseif ($type === 'removed') {
                $html .= "<div class='diff-line diff-removed flex items-start bg-rose-500/15 text-rose-300 border-l-4 border-rose-500 px-3 py-1'>";
                $html .= "<span class='diff-sign select-none w-6 font-bold text-rose-400'>-</span>";
                $html .= "<span class='diff-text flex-1 whitespace-pre-wrap break-all'>{$lineContent}</span>";
                $html .= "</div>";
            } else {
                $html .= "<div class='diff-line diff-unchanged flex items-start text-dark-muted px-3 py-1 hover:bg-dark-surface/50'>";
                $html .= "<span class='diff-sign select-none w-6 text-dark-muted/40'>&nbsp;</span>";
                $html .= "<span class='diff-text flex-1 whitespace-pre-wrap break-all'>{$lineContent}</span>";
                $html .= "</div>";
            }
        }

        $html .= "</div>";
        return $html;
    }

    private function computeLcsMatrix(array $a, array $b): array
    {
        $m = count($a);
        $n = count($b);
        $matrix = array_fill(0, $m + 1, array_fill(0, $n + 1, 0));

        for ($i = 1; $i <= $m; $i++) {
            for ($j = 1; $j <= $n; $j++) {
                if ($a[$i - 1] === $b[$j - 1]) {
                    $matrix[$i][$j] = $matrix[$i - 1][$j - 1] + 1;
                } else {
                    $matrix[$i][$j] = max($matrix[$i - 1][$j], $matrix[$i][$j - 1]);
                }
            }
        }

        return $matrix;
    }

    private function buildDiff(array $matrix, array $a, array $b, int $i, int $j): array
    {
        $diff = [];
        $currI = $i;
        $currJ = $j;

        while ($currI > 0 || $currJ > 0) {
            if ($currI > 0 && $currJ > 0 && $a[$currI - 1] === $b[$currJ - 1]) {
                $diff[] = ['type' => 'unchanged', 'line' => $a[$currI - 1]];
                $currI--;
                $currJ--;
            } elseif ($currJ > 0 && ($currI === 0 || $matrix[$currI][$currJ - 1] >= $matrix[$currI - 1][$currJ])) {
                $diff[] = ['type' => 'added', 'line' => $b[$currJ - 1]];
                $currJ--;
            } elseif ($currI > 0 && ($currJ === 0 || $matrix[$currI][$currJ - 1] < $matrix[$currI - 1][$currJ])) {
                $diff[] = ['type' => 'removed', 'line' => $a[$currI - 1]];
                $currI--;
            }
        }

        return array_reverse($diff);
    }
}
