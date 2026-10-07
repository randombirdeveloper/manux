<?php

declare(strict_types=1);

namespace App\View\Components;

interface ComponentRendererInterface
{
    public function render(string $name, object|array $props = []): string;
}
