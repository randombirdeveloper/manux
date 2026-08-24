<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\View\PageBuilder\LayoutManager;

class ExportLayoutCommand implements CommandInterface
{
    private LayoutManager $layoutManager;

    public function __construct(?LayoutManager $layoutManager = null)
    {
        $this->layoutManager = $layoutManager ?? new LayoutManager();
    }

    public function getName(): string
    {
        return 'layout:export';
    }

    public function getDescription(): string
    {
        return __('cli.export_layout_desc');
    }

    public function execute(array $args): int
    {
        $slug = $args[0] ?? 'default';
        $targetPath = $args[1] ?? 'layout_export.json';
        return $this->handle($slug, $targetPath);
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

