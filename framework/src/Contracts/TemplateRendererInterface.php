<?php

declare(strict_types=1);

namespace Framework\Contracts;

interface TemplateRendererInterface
{
    public function render(string $template, array $context = []): string;

    public function exists(string $template): bool;

    public function addPath(string $path, ?string $namespace = null): void;
}
