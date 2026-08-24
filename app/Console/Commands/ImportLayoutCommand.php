<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\View\PageBuilder\LayoutManager;

class ImportLayoutCommand
{
    private LayoutManager $layoutManager;

    public function __construct(?LayoutManager $layoutManager = null)
    {
        $this->layoutManager = $layoutManager ?? new LayoutManager();
    }

    public function handle(string $filePath): int
    {
        if (!file_exists($filePath)) {
            echo __('cli.invalid_file', ['file' => $filePath]) . PHP_EOL;
            return 1;
        }

        $json = file_get_contents($filePath);
        $data = json_decode((string)$json, true);

        if (empty($data['slug']) || empty($data['layout_data'])) {
            echo __('cli.invalid_file', ['file' => $filePath]) . PHP_EOL;
            return 1;
        }

        $this->layoutManager->saveLayout(
            $data['name'] ?? $data['slug'],
            $data['slug'],
            $data['layout_data'],
            $data['route_pattern'] ?? ''
        );

        echo __('cli.import_success', ['file' => $filePath]) . PHP_EOL;
        return 0;
    }
}

