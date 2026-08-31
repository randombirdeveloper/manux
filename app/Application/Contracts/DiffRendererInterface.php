<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface DiffRendererInterface
{
    public function renderLineDiff(string $oldText, string $newText): string;

    public function renderWordDiff(string $oldText, string $newText): string;
}
