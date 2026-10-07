<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__);
$dirs = [
    $baseDir . '/app/Modules',
    $baseDir . '/app/Plugins',
    $baseDir . '/plugins',
    $baseDir . '/extensions/official',
    $baseDir . '/extensions/platform',
    $baseDir . '/extensions',
];

$updated = 0;

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        continue;
    }

    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $file) {
        if ($file->isFile() && $file->getFilename() === 'extension.json') {
            $path = $file->getPathname();
            $raw = file_get_contents($path);
            if ($raw === false) {
                continue;
            }

            $data = json_decode($raw, true);
            if (!is_array($data)) {
                continue;
            }

            $id = $data['id'] ?? basename(dirname($path));
            $type = $data['type'] ?? 'plugin';
            if (str_contains($path, '/app/Modules/')) {
                $type = 'module';
            } elseif (str_contains($path, '/extensions/platform/')) {
                $type = 'platform';
            }

            $data['id'] = $id;
            $data['name'] = $data['name'] ?? ucwords(str_replace(['_', '-'], ' ', (string)$id));
            $data['type'] = $type;
            $data['version'] = $data['version'] ?? '2.0.0';
            $data['contractVersion'] = '2.0';

            if (!isset($data['activation']) || !is_array($data['activation'])) {
                $isPlatform = ($type === 'platform');
                $isModule = ($type === 'module');
                $mode = $isPlatform ? 'always' : ($isModule ? 'default' : 'opt_in');
                $mutable = !$isPlatform;
                $data['activation'] = [
                    'mode' => $mode,
                    'mutable' => $mutable,
                ];
            }

            if (!isset($data['capabilities']) || !is_array($data['capabilities'])) {
                $caps = [];
                if (isset($data['resources']['routes'])) {
                    $caps[] = 'routes';
                }
                if (isset($data['resources']['views'])) {
                    $caps[] = 'views';
                }
                if (isset($data['resources']['translations'])) {
                    $caps[] = 'translations';
                }
                if (isset($data['resources']['assets'])) {
                    $caps[] = 'assets';
                }
                if (empty($caps)) {
                    $caps = ['general'];
                }
                $data['capabilities'] = $caps;
            }

            if (!isset($data['dependencies']) || !is_array($data['dependencies'])) {
                $data['dependencies'] = [
                    'required' => [],
                    'optional' => [],
                    'conflicts' => [],
                ];
            } else {
                $data['dependencies']['required'] = (array)($data['dependencies']['required'] ?? []);
                $data['dependencies']['optional'] = (array)($data['dependencies']['optional'] ?? []);
                $data['dependencies']['conflicts'] = (array)($data['dependencies']['conflicts'] ?? []);
            }

            if (!isset($data['requires']) || !is_array($data['requires'])) {
                $data['requires'] = [
                    'framework' => '^2.0',
                    'php' => '>=8.3',
                    'extensions' => [],
                    'packages' => [],
                ];
            } else {
                $data['requires']['framework'] = $data['requires']['framework'] ?? '^2.0';
                $data['requires']['php'] = $data['requires']['php'] ?? '>=8.3';
                $data['requires']['extensions'] = (array)($data['requires']['extensions'] ?? []);
                $data['requires']['packages'] = (array)($data['requires']['packages'] ?? []);
            }

            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
            file_put_contents($path, $json);
            $updated++;
        }
    }
}

echo "Migrated {$updated} extension manifests to v2.\n";
