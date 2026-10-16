<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Console\CommandInterface;
use App\Database\Connection;
use App\Infrastructure\Persistence\DatabaseExtensionSelectionRepository;
use Framework\Contracts\Extension\ExtensionType;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ManifestDiscoveryService;

final class ExtensionThemeSelectCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:theme-select';
    }

    public function getDescription(): string
    {
        return 'Select the active system theme with parent validation';
    }

    public function execute(array $args): int
    {
        $targetId = null;
        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if ($arg !== '' && !str_starts_with($arg, '-')) {
                $targetId = $arg;
                break;
            }
        }

        if ($targetId === null) {
            $out = 'Error: Theme ID/slug is required. Usage: php console extension:theme-select <id>' . PHP_EOL;
            echo $out;
            return 1;
        }

        $sources = (new ExtensionSourceFactory())->createSources();
        $discovery = new ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        $themeMap = [];
        $selectedTheme = null;

        foreach ($manifests as $m) {
            if ($m->getType() === ExtensionType::THEME) {
                $themeMap[$m->getId()] = $m;
                $themeData = $m->getThemeData();
                $slug = is_array($themeData) ? (string)($themeData['slug'] ?? '') : '';
                if ($slug !== '') {
                    $themeMap[$slug] = $m;
                }
                if ($m->getId() === $targetId || $slug === $targetId) {
                    $selectedTheme = $m;
                }
            }
        }

        if ($selectedTheme === null) {
            echo sprintf('Error: Theme [%s] not found in catalog.%s', $targetId, PHP_EOL);
            return 1;
        }

        $visited = [$selectedTheme->getId() => true];
        $current = $selectedTheme;

        while (true) {
            $themeData = $current->getThemeData();
            $parentSlug = is_array($themeData) ? ($themeData['parent'] ?? null) : null;
            if (!is_string($parentSlug) || $parentSlug === '') {
                break;
            }

            if (isset($visited[$parentSlug])) {
                echo sprintf('Error: Circular parent theme dependency detected involving [%s].%s', $parentSlug, PHP_EOL);
                return 1;
            }

            if (!isset($themeMap[$parentSlug])) {
                echo sprintf('Error: Parent theme [%s] required by [%s] does not exist.%s', $parentSlug, $current->getId(), PHP_EOL);
                return 1;
            }

            $visited[$parentSlug] = true;
            $current = $themeMap[$parentSlug];
        }

        $container = \App\Core\Container::getInstance();
        $conn = $container->has(Connection::class) ? $container->get(Connection::class) : Connection::getSharedInstance();
        if ($conn !== null) {
            $pdo = $conn->getPdo();
            if ($pdo !== null) {
                $repository = new DatabaseExtensionSelectionRepository($pdo);
                $themeData = $selectedTheme->getThemeData();
                $themeSlug = is_array($themeData) ? (string)($themeData['slug'] ?? $selectedTheme->getId()) : $selectedTheme->getId();
                $repository->selectTheme($selectedTheme->getId(), $themeSlug);
            }
        }

        ExtensionAutoloader::getInstance()->clearCache();
        echo sprintf('Theme [%s] selected as active theme successfully.%s', $targetId, PHP_EOL);
        return 0;
    }
}
