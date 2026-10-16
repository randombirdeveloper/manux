<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Console\CommandInterface;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Engine\ExtensionStateResolver;
use Framework\Engine\ManifestDiscoveryService;

final class ExtensionInfoCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:info';
    }

    public function getDescription(): string
    {
        return 'Display detailed manifest, capabilities, and state information for an extension';
    }

    public function execute(array $args): int
    {
        $asJson = in_array('--json', $args, true);
        $targetId = null;
        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if ($arg !== '' && !str_starts_with($arg, '-')) {
                $targetId = $arg;
                break;
            }
        }

        if ($targetId === null) {
            $out = 'Error: Extension ID is required. Usage: php console extension:info <id>' . PHP_EOL;
            echo $out;
            return 1;
        }

        $sources = (new ExtensionSourceFactory())->createSources();
        $discovery = new ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        $manifest = null;
        foreach ($manifests as $m) {
            if ($m->getId() === $targetId) {
                $manifest = $m;
                break;
            }
        }

        if ($manifest === null) {
            echo sprintf('Error: Extension [%s] not found in catalog.%s', $targetId, PHP_EOL);
            return 1;
        }

        $container = \App\Core\Container::getInstance();
        $isActive = false;
        if ($container->has(ExtensionStateRepositoryInterface::class)) {
            $stateRepo = $container->get(ExtensionStateRepositoryInterface::class);
            $resolver = new ExtensionStateResolver($stateRepo);
            $snapshot = $resolver->resolve($manifests, ExtensionScope::global());
            $isActive = in_array($targetId, $snapshot->getActiveIds(), true);
        }

        $info = [
            'id' => $manifest->getId(),
            'name' => $manifest->getName(),
            'type' => $manifest->getType()->value,
            'version' => $manifest->getVersion(),
            'contract_version' => $manifest->getContractVersion(),
            'status' => $isActive ? 'active' : 'inactive',
            'activation' => [
                'mode' => $manifest->getActivationMode(),
                'mutable' => $manifest->isMutable(),
            ],
            'provider' => $manifest->getProviderClass(),
            'base_path' => $manifest->getBasePath(),
            'dependencies' => is_array($manifest->getDependencies()) ? $manifest->getDependencies() : [
                'required' => method_exists($manifest->getDependencies(), 'getRequired') ? $manifest->getDependencies()->getRequired() : [],
                'optional' => method_exists($manifest->getDependencies(), 'getOptional') ? $manifest->getDependencies()->getOptional() : [],
                'conflicts' => method_exists($manifest->getDependencies(), 'getConflicts') ? $manifest->getDependencies()->getConflicts() : [],
            ],
            'capabilities' => $manifest->getCapabilities(),
            'theme' => $manifest->getTheme(),
        ];

        if ($asJson) {
            echo json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
            return 0;
        }

        echo sprintf('=== Extension Info: %s ===%s', $manifest->getName(), PHP_EOL);
        echo sprintf('%-18s: %s%s', 'ID', $info['id'], PHP_EOL);
        echo sprintf('%-18s: %s%s', 'Type', $info['type'], PHP_EOL);
        echo sprintf('%-18s: %s (contract: %s)%s', 'Version', $info['version'], $info['contract_version'], PHP_EOL);
        echo sprintf('%-18s: %s%s', 'Status', strtoupper($info['status']), PHP_EOL);
        echo sprintf('%-18s: %s (mutable: %s)%s', 'Activation Mode', $info['activation']['mode'], $info['activation']['mutable'] ? 'yes' : 'no', PHP_EOL);
        echo sprintf('%-18s: %s%s', 'Provider', $info['provider'] !== '' ? $info['provider'] : '(none - purely declarative)', PHP_EOL);
        echo sprintf('%-18s: %s%s', 'Path', $info['base_path'], PHP_EOL);

        if (!empty($info['dependencies']['required'])) {
            echo sprintf('%-18s: %s%s', 'Requires', implode(', ', $info['dependencies']['required']), PHP_EOL);
        }
        if (!empty($info['dependencies']['conflicts'])) {
            echo sprintf('%-18s: %s%s', 'Conflicts', implode(', ', $info['dependencies']['conflicts']), PHP_EOL);
        }
        if (!empty($info['capabilities'])) {
            echo sprintf('%-18s: %s%s', 'Capabilities', implode(', ', $info['capabilities']), PHP_EOL);
        }
        if ($info['theme'] !== null) {
            echo sprintf('%-18s: %s%s', 'Theme Slug', $info['theme']['slug'] ?? '-', PHP_EOL);
            echo sprintf('%-18s: %s%s', 'Parent Theme', $info['theme']['parent'] ?? 'none', PHP_EOL);
        }

        return 0;
    }
}
