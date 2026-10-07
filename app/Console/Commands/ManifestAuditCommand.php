<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;
use Framework\Adapter\Source\LocalDirectoryExtensionSource;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Engine\DependencyResolver;
use Framework\Engine\ManifestValidator;
use Framework\Engine\NativeProviderFactory;
use Throwable;

final class ManifestAuditCommand implements CommandInterface
{
    private Translator $translator;
    private string $rootDir;

    public function __construct(Translator $translator, ?string $rootDir = null)
    {
        $this->translator = $translator;
        $this->rootDir = $rootDir ?? \App\Core\Path::base();
    }

    public function getName(): string
    {
        return 'extension:audit';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.extension_audit_desc');
    }

    public function execute(array $args): int
    {
        echo $this->translator->trans('cli.extension_audit_start') . PHP_EOL;

        $source = new LocalDirectoryExtensionSource([
            $this->rootDir . '/app/Modules',
            $this->rootDir . '/app/Plugins',
            $this->rootDir . '/plugins',
            $this->rootDir . '/extensions/official',
            $this->rootDir . '/extensions',
        ]);

        $providerFactory = new NativeProviderFactory();

        $validator = new ManifestValidator($providerFactory, false);
        $resolver = new DependencyResolver();

        $errors = [];
        $manifests = [];
        $validatedIds = [];

        try {
            foreach ($source->discover() as $manifest) {
                if (!$manifest instanceof ExtensionManifest) {
                    continue;
                }

                $id = $manifest->getId();

                try {
                    $validator->validate($manifest, $validatedIds);
                    $validatedIds[] = $id;
                    $manifests[$id] = $manifest;
                } catch (Throwable $e) {
                    $errors[] = $id . ': ' . $e->getMessage();
                }

                $basePath = $manifest->getBasePath();
                $resources = $manifest->getResources();

                foreach ($resources->getRoutes() as $entry) {
                    $routeRel = is_array($entry) ? ($entry['path'] ?? '') : (string)$entry;
                    if ($routeRel !== '') {
                        $fullPath = $basePath . DIRECTORY_SEPARATOR . $routeRel;
                        if (!file_exists($fullPath)) {
                            $errors[] = $id . ': missing route file: ' . $routeRel;
                        }
                    }
                }

                foreach ($resources->getViews() as $entry) {
                    $viewRel = is_array($entry) ? ($entry['path'] ?? '') : (string)$entry;
                    if ($viewRel !== '') {
                        $fullPath = $basePath . DIRECTORY_SEPARATOR . $viewRel;
                        if (!is_dir($fullPath) && !file_exists($fullPath)) {
                            $errors[] = $id . ': missing view path: ' . $viewRel;
                        }
                    }
                }
            }

            if (empty($errors)) {
                $resolver->resolve($manifests, array_keys($manifests));
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }

        if (!empty($errors)) {
            echo $this->translator->trans('cli.extension_audit_error', ['count' => (string)count($errors)]) . PHP_EOL;
            foreach ($errors as $err) {
                echo ' - ' . $err . PHP_EOL;
            }
            return 1;
        }

        echo $this->translator->trans('cli.extension_audit_success', ['count' => (string)count($manifests)]) . PHP_EOL;
        return 0;
    }
}
