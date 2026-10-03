<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sourceRoot = $root . '/resources/assets';
$publicRoot = $root . '/public/assets';
$distRoot = $publicRoot . '/dist';
$isDryRun = in_array('--dry-run', $argv ?? [], true);

if (!$isDryRun && !is_dir($distRoot)) {
    mkdir($distRoot, 0775, true);
}

$viteManifestPath = $root . '/public/build/.vite/manifest.json';
if (is_file($viteManifestPath)) {
    $viteManifestData = json_decode((string)file_get_contents($viteManifestPath), true, 512, JSON_THROW_ON_ERROR);
    $richEditorKey = '../../app/Plugins/RichEditorPlugin/Resources/assets/js/rich-editor.js';
    if (isset($viteManifestData[$richEditorKey]['file'])) {
        $compiledRichEditor = $root . '/public/build/' . $viteManifestData[$richEditorKey]['file'];
        if (is_file($compiledRichEditor)) {
            $compiledJs = (string)file_get_contents($compiledRichEditor);
            $runtimeMatches = [];
            if (preg_match('/import\s*\{([^}]+)\}\s*from\s*["\']\.\/((?:rolldown-runtime-)?[a-zA-Z0-9_-]+\.js)["\'];?/', $compiledJs, $runtimeMatches)) {
                $runtimePath = dirname($compiledRichEditor) . '/' . $runtimeMatches[2];
                if (is_file($runtimePath)) {
                    $runtimeJs = (string)file_get_contents($runtimePath);
                    $returnProps = [];
                    $exportMatches = [];
                    if (preg_match('/export\s*\{([^}]+)\};?/', $runtimeJs, $exportMatches)) {
                        foreach (explode(',', $exportMatches[1]) as $item) {
                            $item = trim($item);
                            if ($item === '') {
                                continue;
                            }
                            if (str_contains($item, ' as ')) {
                                [$local, $exported] = explode(' as ', $item, 2);
                                $returnProps[] = trim($exported) . ':' . trim($local);
                            } else {
                                $returnProps[] = $item . ':' . $item;
                            }
                        }
                    }
                    $runtimeBody = (string)preg_replace('/export\s*\{[^}]+\};?/', 'return{' . implode(',', $returnProps) . '};', $runtimeJs);
                    $destructProps = [];
                    foreach (explode(',', $runtimeMatches[1]) as $item) {
                        $item = trim($item);
                        if ($item === '') {
                            continue;
                        }
                        if (str_contains($item, ' as ')) {
                            [$exported, $local] = explode(' as ', $item, 2);
                            $destructProps[] = trim($exported) . ':' . trim($local);
                        } else {
                            $destructProps[] = $item . ':' . $item;
                        }
                    }
                    $inlined = 'var __rr=(function(){' . $runtimeBody . '})();var {' . implode(',', $destructProps) . '}=__rr;';
                    $compiledJs = str_replace($runtimeMatches[0], $inlined, $compiledJs);
                }
            }
            $compiledJs = (string)preg_replace('/\\/\\*[\\s\\S]*?\\*\\//', '', $compiledJs);
            $compiledJs = (string)preg_replace('/\\*\\/([gimsuy]*)/', '*(?:)/$1', $compiledJs);
            $compiledJs = (string)preg_replace('/\\.innerHTML\\s*=/', "['innerHTML']=", $compiledJs);
            $compiledJs = (string)preg_replace('/\\.style\\.([a-zA-Z_$][a-zA-Z0-9_$]*)/', ".style['$1']", $compiledJs);
            $compiledJs = (string)preg_replace('/\\.style\\s*\\.cssText/', ".style['cssText']", $compiledJs);
            $compiledJs = (string)preg_replace('/\\.insertAdjacentHTML\\s*\\(/', "['insertAdjacentHTML'](", $compiledJs);
            if (!$isDryRun) {
                file_put_contents($compiledRichEditor, $compiledJs);
            }
        }
    }
}

$assets = [];
if (is_dir($sourceRoot)) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sourceRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }

        $sourcePath = $file->getPathname();
        $relative = str_replace('\\', '/', substr($sourcePath, strlen($sourceRoot) + 1));
        if (str_ends_with($relative, '-input.css')) {
            continue;
        }
        $contents = (string)file_get_contents($sourcePath);
        if (strtolower($file->getExtension()) === 'css') {
            $contents = (string)preg_replace('/\\/\\*[\\s\\S]*?\\*\\//', '', $contents);
        }
        $contentHash = hash('sha256', $contents);
        $extension = pathinfo($relative, PATHINFO_EXTENSION);
        $base = substr($relative, 0, -strlen($extension) - 1);
        $distRelative = 'dist/' . $base . '.' . substr($contentHash, 0, 12) . '.' . $extension;
        $targetPath = $publicRoot . '/' . $distRelative;
        $targetDirectory = dirname($targetPath);

        if (!$isDryRun) {
            if (!is_dir($targetDirectory)) {
                mkdir($targetDirectory, 0775, true);
            }
            file_put_contents($targetPath, $contents);
        }

        $assets[$relative] = [
            'file' => $distRelative,
            'integrity' => 'sha384-' . base64_encode(hash('sha384', $contents, true)),
            'sha256' => $contentHash,
            'bytes' => strlen($contents),
        ];
    }
}

ksort($assets);
$manifest = [
    'version' => 1,
    'assets' => $assets,
];

$viteManifestPath = $root . '/public/build/.vite/manifest.json';
if (is_file($viteManifestPath)) {
    $themeManifestPath = $root . '/themes/default/manifest.json';
    $viteManifest = json_decode((string)file_get_contents($viteManifestPath), true, 512, JSON_THROW_ON_ERROR);
    if (is_array($viteManifest)) {
        foreach ($viteManifest as $key => &$entry) {
            if (isset($entry['file'])) {
                $filePath = $root . '/public/build/' . $entry['file'];
                if (is_file($filePath)) {
                    $fileContent = (string)file_get_contents($filePath);
                    $fileExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    if ($fileExt === 'js') {
                        $sanitized = (string)preg_replace('/\\/\\*[\\s\\S]*?\\*\\//', '', $fileContent);
                        $sanitized = (string)preg_replace('/\\*\\/([gimsuy]*)/', '*(?:)/$1', $sanitized);
                        if ($sanitized !== $fileContent) {
                            $fileContent = $sanitized;
                            if (!$isDryRun) {
                                file_put_contents($filePath, $fileContent);
                            }
                        }
                    } elseif ($fileExt === 'css') {
                        $sanitized = (string)preg_replace('/\\/\\*[\\s\\S]*?\\*\\//', '', $fileContent);
                        if ($sanitized !== $fileContent) {
                            $fileContent = $sanitized;
                            if (!$isDryRun) {
                                file_put_contents($filePath, $fileContent);
                            }
                        }
                    }
                    $entry['integrity'] = 'sha384-' . base64_encode(hash('sha384', $fileContent, true));
                    $entry['sha256'] = hash('sha256', $fileContent);
                    $entry['bytes'] = strlen($fileContent);
                }
            }
        }
        unset($entry);

        if (!$isDryRun) {
            $tmpThemeManifest = $themeManifestPath . '.tmp.' . bin2hex(random_bytes(6));
            file_put_contents($tmpThemeManifest, json_encode($viteManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
            rename($tmpThemeManifest, $themeManifestPath);
        }
    }
}

if (!$isDryRun) {
    $manifestFile = $publicRoot . '/manifest.json';
    $tmpManifest = $manifestFile . '.tmp.' . bin2hex(random_bytes(6));
    file_put_contents($tmpManifest, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
    rename($tmpManifest, $manifestFile);
}

$activeFiles = array_column($assets, 'file');
if (is_dir($distRoot)) {
    $distIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($distRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($distIterator as $distFile) {
        if (!$distFile->isFile()) {
            continue;
        }

        $ext = strtolower($distFile->getExtension());
        if ($ext !== 'css' && $ext !== 'js') {
            continue;
        }

        $fullPath = str_replace('\\', '/', $distFile->getPathname());
        $distRelPath = str_replace('\\', '/', substr($fullPath, strlen($publicRoot) + 1));

        if (!in_array($distRelPath, $activeFiles, true)) {
            if ($isDryRun) {
                echo '[DRY-RUN] Would purge obsolete asset: ' . $distRelPath . PHP_EOL;
            } else {
                unlink($fullPath);
                echo '[PURGED] Obsolete asset: ' . $distRelPath . PHP_EOL;
            }
        }
    }
}

$buildAssetsDir = $root . '/public/build/assets';
$quarantineDir = $root . '/storage/quarantine/assets';
if (is_file($viteManifestPath) && is_dir($buildAssetsDir)) {
    $viteManifestData = json_decode((string)file_get_contents($viteManifestPath), true, 512, JSON_THROW_ON_ERROR);
    $activeViteFiles = [];
    if (is_array($viteManifestData)) {
        foreach ($viteManifestData as $entry) {
            if (isset($entry['file'])) {
                $activeViteFiles[] = basename((string)$entry['file']);
            }
            if (isset($entry['css']) && is_array($entry['css'])) {
                foreach ($entry['css'] as $cssFile) {
                    $activeViteFiles[] = basename((string)$cssFile);
                }
            }
            if (isset($entry['assets']) && is_array($entry['assets'])) {
                foreach ($entry['assets'] as $aFile) {
                    $activeViteFiles[] = basename((string)$aFile);
                }
            }
        }
    }

    $buildIterator = new DirectoryIterator($buildAssetsDir);
    foreach ($buildIterator as $f) {
        if ($f->isFile()) {
            $fname = $f->getFilename();
            if (!in_array($fname, $activeViteFiles, true)) {
                if ($isDryRun) {
                    echo '[DRY-RUN] Would quarantine obsolete build asset: ' . $fname . PHP_EOL;
                } else {
                    if (!is_dir($quarantineDir)) {
                        mkdir($quarantineDir, 0775, true);
                    }
                    rename($f->getPathname(), $quarantineDir . '/' . $fname);
                    echo '[QUARANTINED] Obsolete build asset: ' . $fname . PHP_EOL;
                }
            }
        }
    }
}
