<?php

declare(strict_types=1);

namespace App\View\Components;

interface ComponentInterface
{
    public function getName(): string;
    public function getCategory(): string;
    public function getIcon(): string;
    public function getDefaultProps(): array;
    public function getEditableProps(): array;
    public function render(array $props = [], array $slots = []): string;
    public function renderEditor(array $props = []): string;
}

