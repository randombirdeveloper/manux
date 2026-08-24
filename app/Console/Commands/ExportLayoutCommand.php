<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\View\PageBuilder\LayoutManager;

class ExportLayoutCommand
{
    private LayoutManager $layoutManager;

    public function __construct(?LayoutManager $layoutManager = null)
    {
        $this->layoutManager = $layoutManager ?? new LayoutManager();
    }

    public function handle(string $slug, string $targetPath): int
    {
        $layout = $this->layoutManager->getLayoutBySlug($slug);

        if (!$layout) {
            echo __('cli.layout_not_found', ['slug' => $slug]) . PHP_EOL;
            return 1;
        }

        $json = json_encode($layout, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($targetPath, $json);

        echo __('cli.export_success', ['file' => $targetPath]) . PHP_EOL;
        return 0;
    }
}

