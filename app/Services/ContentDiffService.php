<?php

declare(strict_types=1);

namespace App\Services;

final class ContentDiffService
{
    public function computeDiff(string $oldText, string $newText): array
    {
        $oldLines = explode("\n", str_replace(["\r\n", "\r"], "\n", $oldText));
        $newLines = explode("\n", str_replace(["\r\n", "\r"], "\n", $newText));

        $lcs = $this->longestCommonSubsequence($oldLines, $newLines);
        $diff = [];
        $i = 0;
        $j = 0;
        $oldLineNo = 1;
        $newLineNo = 1;

        while ($i < count($oldLines) || $j < count($newLines)) {
            if ($i < count($oldLines) && $j < count($newLines) && $oldLines[$i] === $newLines[$j]) {
                $diff[] = [
                    'type' => 'unchanged',
                    'old_line' => $oldLineNo++,
                    'new_line' => $newLineNo++,
                    'content' => $oldLines[$i],
                ];
                $i++;
                $j++;
            } elseif ($j < count($newLines) && ($i >= count($oldLines) || $this->shouldAdd($oldLines, $newLines, $i, $j, $lcs))) {
                $diff[] = [
                    'type' => 'added',
                    'old_line' => null,
                    'new_line' => $newLineNo++,
                    'content' => $newLines[$j],
                ];
                $j++;
            } elseif ($i < count($oldLines)) {
                $diff[] = [
                    'type' => 'removed',
                    'old_line' => $oldLineNo++,
                    'new_line' => null,
                    'content' => $oldLines[$i],
                ];
                $i++;
            }
        }

        return $diff;
    }

    public function renderUnifiedDiffHtml(string $oldText, string $newText): string
    {
        $diff = $this->computeDiff($oldText, $newText);
        $html = '<div class="diff-view font-mono text-xs overflow-x-auto rounded-lg border border-dark-border bg-dark-bg p-2 space-y-0.5">';

        foreach ($diff as $line) {
            $escaped = sanitize($line['content']);
            if ($escaped === '') {
                $escaped = '&nbsp;';
            }

            if ($line['type'] === 'added') {
                $html .= "<div class='diff-line diff-line--added bg-emerald-500/10 text-emerald-400 px-2 py-0.5 rounded flex items-center gap-3'><span class='select-none text-emerald-600 font-bold w-4 text-center'>+</span><span>{$escaped}</span></div>";
            } elseif ($line['type'] === 'removed') {
                $html .= "<div class='diff-line diff-line--removed bg-rose-500/10 text-rose-400 px-2 py-0.5 rounded flex items-center gap-3'><span class='select-none text-rose-600 font-bold w-4 text-center'>-</span><span>{$escaped}</span></div>";
            } else {
                $html .= "<div class='diff-line diff-line--unchanged text-dark-muted px-2 py-0.5 flex items-center gap-3'><span class='select-none text-slate-600 w-4 text-center'>&nbsp;</span><span>{$escaped}</span></div>";
            }
        }

        $html .= '</div>';
        return $html;
    }

    private function longestCommonSubsequence(array $a, array $b): array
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

    private function shouldAdd(array $a, array $b, int $i, int $j, array $lcs): bool
    {
        $m = count($a);
        $n = count($b);
        if ($i >= $m) {
            return true;
        }
        return $lcs[$i][$j + 1] >= $lcs[$i + 1][$j];
    }
}
