<?php

declare(strict_types=1);

namespace App\View\Components;

abstract class AbstractComponent implements ComponentInterface
{
    protected function mergeProps(array $props): array
    {
        return array_merge($this->getDefaultProps(), $props);
    }

    protected function sanitize(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function renderEditor(array $props = []): string
    {
        return $this->render($props);
    }
}

