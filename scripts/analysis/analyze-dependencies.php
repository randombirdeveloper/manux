<?php

declare(strict_types=1);

final class DependencyAnalyzer
{
    private string $rootDir;

    public function __construct(string $rootDir)
    {
        $this->rootDir = $rootDir;
    }

    public function run(): array
    {
        $appDir = $this->rootDir . '/app';
        $report = [
            'core_references_to_modules' => [],
            'core_references_to_plugins' => [],
            'static_container_calls' => [],
            'module_aliases_count' => 0,
        ];

        $coreDir = $appDir . '/Core';
        if (is_dir($coreDir)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($coreDir, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $content = (string)file_get_contents($file->getPathname());
                    if (str_contains($content, 'App\\Modules\\')) {
                        $report['core_references_to_modules'][] = $file->getPathname();
                    }
                    if (str_contains($content, 'App\\Plugins\\')) {
                        $report['core_references_to_plugins'][] = $file->getPathname();
                    }
                    if (preg_match_all('/(?:app\(\)|Container::getInstance\(\))/', $content, $matches)) {
                        $report['static_container_calls'][$file->getPathname()] = count($matches[0]);
                    }
                }
            }
        }

        $aliasFile = $appDir . '/Modules/module_aliases.php';
        if (is_file($aliasFile)) {
            $aliasContent = (string)file_get_contents($aliasFile);
            $report['module_aliases_count'] = substr_count($aliasContent, '=>');
        }

        return $report;
    }
}

$analyzer = new DependencyAnalyzer(dirname(__DIR__));
$result = $analyzer->run();
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
