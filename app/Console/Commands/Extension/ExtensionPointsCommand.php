<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Console\CommandInterface;
use App\Services\Extension\ExtensionPointsCatalog;

final class ExtensionPointsCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:points';
    }

    public function getDescription(): string
    {
        return 'List stable extension points (slots, hooks, events, service tags, contributions)';
    }

    public function execute(array $args): int
    {
        $asJson = in_array('--json', $args, true);
        $all = ExtensionPointsCatalog::all();

        if ($asJson) {
            echo json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
            return 0;
        }

        $out = '=== Extension Points Catalog (v4) ===' . PHP_EOL . PHP_EOL;
        echo $out;

        foreach ($all as $category => $items) {
            echo sprintf('--- %s (%d) ---%s', strtoupper((string)$category), count($items), PHP_EOL);
            foreach ($items as $name => $meta) {
                $desc = $meta['description'] ?? '';
                $extra = [];
                if (isset($meta['context'])) {
                    $extra[] = 'context: ' . $meta['context'];
                }
                if (isset($meta['type'])) {
                    $extra[] = 'type: ' . $meta['type'];
                }
                if (isset($meta['interface'])) {
                    $extra[] = 'interface: ' . $meta['interface'];
                }
                $extraStr = !empty($extra) ? ' [' . implode(', ', $extra) . ']' : '';
                echo sprintf('  * %-28s : %s%s%s', $name, $desc, $extraStr, PHP_EOL);
            }
            echo PHP_EOL;
        }

        return 0;
    }
}
