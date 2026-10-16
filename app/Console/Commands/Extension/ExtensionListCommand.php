<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Console\CommandInterface;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Engine\ExtensionStateResolver;
use Framework\Engine\ManifestDiscoveryService;

final class ExtensionListCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:list';
    }

    public function getDescription(): string
    {
        return 'List all registered extensions and themes with status';
    }

    public function execute(array $args): int
    {
        $asJson = in_array('--json', $args, true);
        $filterType = null;
        foreach ($args as $arg) {
            if (str_starts_with($arg, '--type=')) {
                $filterType = strtolower(substr($arg, 7));
            }
        }

        $sources = (new ExtensionSourceFactory())->createSources();
        $discovery = new ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        $container = \App\Core\Container::getInstance();
        $stateRepo = $container->has(ExtensionStateRepositoryInterface::class)
            ? $container->get(ExtensionStateRepositoryInterface::class)
            : null;

        $activeIds = [];
        if ($stateRepo !== null) {
            $resolver = new ExtensionStateResolver($stateRepo);
            $snapshot = $resolver->resolve($manifests, ExtensionScope::global());
            $activeIds = $snapshot->getActiveIds();
        }

        $list = [];
        foreach ($manifests as $m) {
            $type = $m->getType()->value;
            if ($filterType !== null && $type !== $filterType) {
                continue;
            }

            $id = $m->getId();
            $status = in_array($id, $activeIds, true) ? 'active' : 'inactive';

            $list[] = [
                'id' => $id,
                'name' => $m->getName(),
                'type' => $type,
                'version' => $m->getVersion(),
                'status' => $status,
                'source' => self::detectSource($m->getBasePath()),
            ];
        }

        if ($asJson) {
            echo json_encode([
                'total' => count($list),
                'extensions' => $list,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
            return 0;
        }

        echo sprintf('Found %d extension(s):%s%s', count($list), PHP_EOL, PHP_EOL);
        echo sprintf('%-30s | %-10s | %-8s | %-8s | %s%s', 'ID', 'TYPE', 'VERSION', 'STATUS', 'SOURCE', PHP_EOL);
        echo str_repeat('-', 75) . PHP_EOL;

        foreach ($list as $item) {
            echo sprintf(
                '%-30s | %-10s | %-8s | %-8s | %s%s',
                $item['id'],
                $item['type'],
                $item['version'],
                $item['status'],
                $item['source'],
                PHP_EOL
            );
        }

        return 0;
    }

    private static function detectSource(string $basePath): string
    {
        $normalized = str_replace('\\', '/', $basePath);
        if (str_contains($normalized, 'extensions/platform')) {
            return 'platform';
        }
        if (str_contains($normalized, 'app/Modules')) {
            return 'module';
        }
        if (str_contains($normalized, 'extensions/official')) {
            return 'official';
        }
        if (str_contains($normalized, 'app/Plugins')) {
            return 'builtin';
        }
        if (str_contains($normalized, 'themes')) {
            return 'theme';
        }
        if (str_contains($normalized, 'extensions/local')) {
            return 'local';
        }
        return 'installed';
    }
}
