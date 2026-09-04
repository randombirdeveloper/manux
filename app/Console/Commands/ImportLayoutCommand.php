<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface;
use App\View\PageBuilder\LayoutManager;

class ImportLayoutCommand implements CommandInterface
{
    private ?LayoutManager $layoutManager;

    public function __construct(?LayoutManager $layoutManager = null)
    {
        $this->layoutManager = $layoutManager;
    }

    private function getLayoutManager(): LayoutManager
    {
        if ($this->layoutManager === null) {
            if (function_exists('app') && app()->has(PageLayoutRepositoryInterface::class)) {
                $this->layoutManager = new LayoutManager(app(PageLayoutRepositoryInterface::class));
            } else {
                $this->layoutManager = new LayoutManager();
            }
        }
        return $this->layoutManager;
    }

    public function getName(): string
    {
        return 'layout:import';
    }

    public function getDescription(): string
    {
        return __('cli.import_layout_desc');
    }

    public function execute(array $args): int
    {
        $filePath = $args[0] ?? '';
        return $this->handle($filePath);
    }

    public function handle(string $filePath): int
    {
        if (!$filePath || !file_exists($filePath)) {
            echo __('cli.invalid_file', ['file' => $filePath]) . PHP_EOL;
            return 1;
        }

        $json = file_get_contents($filePath);
        $data = json_decode((string)$json, true);

        if (empty($data['slug']) || empty($data['layout_data'])) {
            echo __('cli.invalid_file', ['file' => $filePath]) . PHP_EOL;
            return 1;
        }

        $this->getLayoutManager()->saveLayout(
            $data['name'] ?? $data['slug'],
            $data['slug'],
            $data['layout_data'],
            $data['route_pattern'] ?? ''
        );

        echo __('cli.import_success', ['file' => $filePath]) . PHP_EOL;
        return 0;
    }
}

