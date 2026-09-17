#!/usr/bin/env php
<?php

declare(strict_types=1);

ini_set('memory_limit', '512M');

/**
 * Migration & Audit Tool for replacing htmlspecialchars with custom sanitize() helper.
 *
 * Usage:
 *   php bin/migrate-sanitize.php --scan
 *   php bin/migrate-sanitize.php --dry-run
 *   php bin/migrate-sanitize.php --fix
 *   php bin/migrate-sanitize.php --fix --path=themes/default
 *   php bin/migrate-sanitize.php --rollback
 */
final class SanitizeMigrator
{
    private string $rootDir;
    private array $options;
    private int $inspectedFiles = 0;
    private int $affectedFiles = 0;
    private int $totalReplacements = 0;
    private int $totalOccurrences = 0;
    private array $findings = [];
    private array $errors = [];

    private const EXCLUDED_DIRS = [
        'vendor',
        'node_modules',
        '.git',
        'storage',
        'public/build',
        'public/assets',
        'public/themes',
        '.system_generated',
        'scratch',
    ];

    private const EXCLUDED_FILES = [
        'app/Security/Sanitizer.php',
        'app/Security/XssFilter.php',
        'bin/migrate-sanitize.php',
    ];

    private const TARGET_EXTENSIONS = [
        'php',
    ];

    public function __construct(string $rootDir, array $options = [])
    {
        $this->rootDir = rtrim($rootDir, '/\\');
        $this->options = array_merge([
            'scan' => false,
            'dry-run' => false,
            'fix' => false,
            'backup' => false,
            'rollback' => false,
            'json' => false,
            'quiet' => false,
            'path' => '',
            'target-func' => 'sanitize',
            'keep-xml' => true,
        ], $options);
    }

    public function run(): int
    {
        if ($this->options['rollback']) {
            return $this->rollbackBackups();
        }

        $files = $this->discoverFiles();

        foreach ($files as $file) {
            $this->processFile($file);
        }

        if ($this->options['json']) {
            $this->renderJson();
        } else {
            $this->renderConsoleOutput();
        }

        return count($this->errors) > 0 ? 1 : 0;
    }

    private function discoverFiles(): array
    {
        $scanPath = $this->rootDir;
        if (!empty($this->options['path'])) {
            $scanPath .= '/' . ltrim($this->options['path'], '/');
        }

        if (is_file($scanPath)) {
            return [$scanPath];
        }

        if (!is_dir($scanPath)) {
            $this->errors[] = "Belirtilen yol bulunamadı: " . $this->options['path'];
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($scanPath, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isLink() || !$fileInfo->isFile()) {
                continue;
            }

            $ext = strtolower($fileInfo->getExtension());
            if (!in_array($ext, self::TARGET_EXTENSIONS, true)) {
                continue;
            }

            $absPath = $fileInfo->getRealPath();
            if (!$absPath) {
                continue;
            }

            $relPath = ltrim(str_replace($this->rootDir, '', $absPath), '/\\');

            if ($this->isExcluded($relPath)) {
                continue;
            }

            $files[] = $absPath;
        }

        $files = array_values(array_unique($files));
        sort($files);
        return $files;
    }

    private function isExcluded(string $relPath): bool
    {
        $normalized = str_replace('\\', '/', $relPath);

        foreach (self::EXCLUDED_FILES as $excludedFile) {
            if ($normalized === $excludedFile) {
                return true;
            }
        }

        foreach (self::EXCLUDED_DIRS as $excludedDir) {
            if ($normalized === $excludedDir || str_starts_with($normalized, $excludedDir . '/')) {
                return true;
            }
        }

        return false;
    }

    private function processFile(string $filePath): void
    {
        $this->inspectedFiles++;
        $relPath = ltrim(str_replace($this->rootDir, '', $filePath), '/\\');
        $content = file_get_contents($filePath);
        if ($content === false) {
            $this->errors[] = "Dosya okunamadı: $relPath";
            return;
        }

        if (!str_contains(strtolower($content), 'htmlspecialchars')) {
            return;
        }

        $targetFunc = $this->options['target-func'] ?? 'sanitize';
        $keepXml = (bool)$this->options['keep-xml'];

        $currentCode = $content;
        $fileReplacements = 0;
        $maxPasses = 5;
        $pass = 0;

        do {
            [$transformed, $replacedThisPass] = $this->transformTokens($currentCode, $targetFunc, $keepXml);
            $currentCode = $transformed;
            $fileReplacements += $replacedThisPass;
            $pass++;
        } while ($replacedThisPass > 0 && $pass < $maxPasses);

        if ($fileReplacements === 0) {
            return;
        }

        $this->affectedFiles++;
        $this->totalReplacements += $fileReplacements;

        $finding = [
            'file' => $relPath,
            'replacements' => $fileReplacements,
        ];

        if ($this->options['dry-run'] || $this->options['scan']) {
            $this->findings[] = $finding;
            return;
        }

        if ($this->options['fix']) {
            // Verify syntax before writing
            $syntaxOk = $this->verifySyntax($currentCode, $relPath);
            if (!$syntaxOk) {
                $this->errors[] = "Syntax hatası tespit edildi, dosya değiştirilmedi: $relPath";
                return;
            }

            if ($this->options['backup']) {
                $backupPath = $filePath . '.bak';
                file_put_contents($backupPath, $content);
            }

            if (file_put_contents($filePath, $currentCode) === false) {
                $this->errors[] = "Dosyaya yazılamadı: $relPath";
                return;
            }

            $this->findings[] = $finding;
        }
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function transformTokens(string $code, string $targetFunc, bool $keepXml): array
    {
        $tokens = token_get_all($code);
        $count = count($tokens);
        $modified = '';
        $replacements = 0;

        for ($i = 0; $i < $count; $i++) {
            $tok = $tokens[$i];

            if (is_array($tok) && $tok[0] === T_STRING && strcasecmp($tok[1], 'htmlspecialchars') === 0) {
                // Ensure it is not a method call or function definition
                $prev = $i - 1;
                while ($prev >= 0 && is_array($tokens[$prev]) && in_array($tokens[$prev][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                    $prev--;
                }
                if ($prev >= 0 && is_array($tokens[$prev]) && in_array($tokens[$prev][0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION], true)) {
                    $modified .= $tok[1];
                    continue;
                }

                // Check next non-whitespace token is '('
                $next = $i + 1;
                while ($next < $count && is_array($tokens[$next]) && in_array($tokens[$next][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                    $next++;
                }

                if ($next >= $count || $tokens[$next] !== '(') {
                    $modified .= $tok[1];
                    continue;
                }

                // Collect arguments with balanced depth tracking
                $j = $next + 1;
                $parenDepth = 1;
                $bracketDepth = 0;
                $curlyDepth = 0;
                $args = [''];
                $argIndex = 0;

                while ($j < $count && $parenDepth > 0) {
                    $t = $tokens[$j];
                    if ($t === '(') {
                        $parenDepth++;
                        $args[$argIndex] .= '(';
                    } elseif ($t === ')') {
                        $parenDepth--;
                        if ($parenDepth > 0) {
                            $args[$argIndex] .= ')';
                        }
                    } elseif ($t === '[' || (is_array($t) && $t[0] === T_ARRAY)) {
                        $bracketDepth++;
                        $args[$argIndex] .= is_array($t) ? $t[1] : $t;
                    } elseif ($t === ']') {
                        if ($bracketDepth > 0) {
                            $bracketDepth--;
                        }
                        $args[$argIndex] .= ']';
                    } elseif ($t === '{' || (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
                        $curlyDepth++;
                        $args[$argIndex] .= is_array($t) ? $t[1] : $t;
                    } elseif ($t === '}') {
                        if ($curlyDepth > 0) {
                            $curlyDepth--;
                        }
                        $args[$argIndex] .= '}';
                    } elseif ($t === ',' && $parenDepth === 1 && $bracketDepth === 0 && $curlyDepth === 0) {
                        $argIndex++;
                        $args[$argIndex] = '';
                    } else {
                        $args[$argIndex] .= is_array($t) ? $t[1] : $t;
                    }
                    $j++;
                }

                $firstArg = trim($args[0]);
                $numArgs = count($args);

                if ($numArgs > 1) {
                    $remainingArgs = trim(implode(',', array_slice($args, 1)));
                    if (str_contains($remainingArgs, 'ENT_XML1')) {
                        if ($keepXml) {
                            // Keep original
                            for ($k = $i; $k < $j; $k++) {
                                $modified .= is_array($tokens[$k]) ? $tokens[$k][1] : $tokens[$k];
                            }
                            $i = $j - 1;
                            continue;
                        }
                        // Convert to sanitize($firstArg, 'xml')
                        $modified .= $targetFunc . '(' . $firstArg . ", 'xml')";
                        $replacements++;
                        $i = $j - 1;
                        continue;
                    }
                }

                $modified .= $targetFunc . '(' . $firstArg . ')';
                $replacements++;
                $i = $j - 1;
                continue;
            }

            $modified .= is_array($tok) ? $tok[1] : $tok;
        }

        return [$modified, $replacements];
    }

    private function verifySyntax(string $phpCode, string $relPath): bool
    {
        $tmp = tempnam(sys_get_temp_dir(), 'php_lint_');
        if (!$tmp) {
            return true;
        }

        file_put_contents($tmp, $phpCode);
        $output = [];
        $exitCode = 0;
        exec('php -l ' . escapeshellarg($tmp) . ' 2>&1', $output, $exitCode);
        @unlink($tmp);

        return $exitCode === 0;
    }

    private function rollbackBackups(): int
    {
        $files = $this->discoverFiles();
        $restored = 0;

        foreach ($files as $file) {
            $backup = $file . '.bak';
            if (file_exists($backup)) {
                rename($backup, $file);
                $restored++;
            }
        }

        echo "\033[1;32mRollback tamamlandı: $restored adet dosya .bak yedeklerinden geri yüklendi.\033[0m\n";
        return 0;
    }

    private function renderConsoleOutput(): void
    {
        $mode = $this->options['fix'] ? 'FIX' : ($this->options['dry-run'] ? 'DRY-RUN' : 'SCAN');
        $color = $this->options['fix'] ? "\033[1;32m" : ($this->options['dry-run'] ? "\033[1;33m" : "\033[1;36m");

        echo "\n{$color}=======================================================\033[0m\n";
        echo "{$color}  htmlspecialchars -> {$this->options['target-func']}() Migrasyon Aracı ({$mode})\033[0m\n";
        echo "{$color}=======================================================\033[0m\n\n";

        if (!$this->options['quiet'] && count($this->findings) > 0) {
            echo sprintf("%-65s %s\n", "\033[1mDosya\033[0m", "\033[1mDeğişim Sayısı\033[0m");
            echo str_repeat('-', 80) . "\n";

            foreach ($this->findings as $f) {
                echo sprintf("%-65s %d\n", $f['file'], $f['replacements']);
            }
            echo str_repeat('-', 80) . "\n\n";
        }

        echo "\033[1mÖzet:\033[0m\n";
        echo "  İncelenen dosya sayısı  : " . $this->inspectedFiles . "\n";
        echo "  Etkilenen dosya sayısı  : " . $this->affectedFiles . "\n";
        echo "  Toplam dönüşüm sayısı   : " . $this->totalReplacements . "\n";
        echo "  Hedef fonksiyon         : " . $this->options['target-func'] . "()\n";
        echo "  XML modu                : " . ($this->options['keep-xml'] ? 'Korundu (ENT_XML1)' : 'Dönüştürüldü (xml)') . "\n";

        if (count($this->errors) > 0) {
            echo "\n\033[1;31mHatalar (" . count($this->errors) . "):\033[0m\n";
            foreach ($this->errors as $err) {
                echo "  - $err\n";
            }
        } elseif ($this->options['fix']) {
            echo "\n\033[1;32m✔ Tüm dosyalar başarıyla güncellendi ve PHP syntax testinden geçti!\033[0m\n";
        } elseif ($this->options['dry-run']) {
            echo "\n\033[1;33mℹ Bu bir simülasyondur. Değişiklikleri diske yazmak için --fix bayrağını kullanın.\033[0m\n";
        } else {
            echo "\n\033[1;36mℹ Tarama tamamlandı. Uygulamak için --fix bayrağını kullanın.\033[0m\n";
        }
        echo "\n";
    }

    private function renderJson(): void
    {
        echo json_encode([
            'mode' => $this->options['fix'] ? 'fix' : ($this->options['dry-run'] ? 'dry-run' : 'scan'),
            'inspected_files' => $this->inspectedFiles,
            'affected_files' => $this->affectedFiles,
            'total_replacements' => $this->totalReplacements,
            'target_func' => $this->options['target-func'],
            'keep_xml' => $this->options['keep-xml'],
            'errors' => $this->errors,
            'findings' => $this->findings,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }
}

// CLI Execution Entry Point
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $opts = getopt('', [
        'scan',
        'dry-run',
        'fix',
        'backup',
        'rollback',
        'json',
        'quiet',
        'path::',
        'target-func::',
        'keep-xml::',
        'convert-xml',
    ]);

    $rootDir = dirname(__DIR__);
    $options = [
        'scan' => isset($opts['scan']) || (!isset($opts['fix']) && !isset($opts['dry-run']) && !isset($opts['rollback'])),
        'dry-run' => isset($opts['dry-run']),
        'fix' => isset($opts['fix']),
        'backup' => isset($opts['backup']),
        'rollback' => isset($opts['rollback']),
        'json' => isset($opts['json']),
        'quiet' => isset($opts['quiet']),
        'path' => $opts['path'] ?? '',
        'target-func' => $opts['target-func'] ?? 'sanitize',
        'keep-xml' => !isset($opts['convert-xml']) && (!isset($opts['keep-xml']) || $opts['keep-xml'] !== '0'),
    ];

    $migrator = new SanitizeMigrator($rootDir, $options);
    $exitCode = $migrator->run();
    exit($exitCode);
}
