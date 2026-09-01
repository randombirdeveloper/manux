<?php

declare(strict_types=1);

namespace App\View\Editor;

interface RichEditorFormatterInterface
{
    public function render(string $content): string;
    public function sanitize(string $html): string;
}
