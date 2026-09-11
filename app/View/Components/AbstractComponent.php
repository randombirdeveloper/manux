<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Services\TextPresenter;

abstract class AbstractComponent implements ComponentInterface
{
    protected function mergeProps(array $props): array
    {
        return array_merge($this->getDefaultProps(), $props);
    }

    protected function sanitize(string $value): string
    {
        return TextPresenter::safeText($value);
    }

    public function renderEditor(array $props = []): string
    {
        return $this->render($props);
    }
}

