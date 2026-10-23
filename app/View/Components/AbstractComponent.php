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

    protected function sanitizeUrl(string $value): string
    {
        return \App\Security\Sanitizer::clean($value, 'url');
    }

    protected function renderView(string $alias, array $context = []): string
    {
        return trim(\App\Core\FileLoader::capture($alias, $context));
    }

    public function renderEditor(array $props = []): string
    {
        return $this->render($props);
    }

    public function resolveContext(array $props = [], array $slots = []): array
    {
        $mergedProps = $this->mergeProps($props);
        return array_merge($mergedProps, $slots, [
            'props' => $mergedProps,
            'slots' => $slots,
        ]);
    }
}
