<?php

declare(strict_types=1);

ini_set('memory_limit', '512M');

final class InlineAssetsAuditor
{
    private string $rootDir;
    private array $options;
    private array $violations = [];
    private int $scannedFilesCount = 0;

    private const EXCLUDED_DIRS = [
        'vendor',
        'node_modules',
        '.git',
        '.tools',
        'testsprite_tests',
        'storage',
        'public/build',
        'public/assets/dist',
        'public/assets/vendor',
        '.system_generated',
        'test-results',
        'tests',
        'bin',
    ];

    public function __construct(string $rootDir, array $options = [])
    {
        $this->rootDir = rtrim(str_replace('\\', '/', $rootDir), '/');
        $this->options = array_merge([
            'format' => 'text',
            'output' => null,
            'check' => false,
            'path' => null,
        ], $options);
    }

    public function run(): int
    {
        $target = $this->options['path'] !== null
            ? $this->resolvePath($this->options['path'])
            : $this->rootDir;

        if (is_file($target)) {
            $this->auditFile($target);
        } elseif (is_dir($target)) {
            $this->auditDirectory($target);
        } else {
            fwrite(STDERR, "Target path does not exist: {$target}\n");
            return 2;
        }

        $report = $this->generateReport();
        if ($this->options['output'] !== null) {
            $outputPath = $this->resolvePath($this->options['output']);
            $dir = dirname($outputPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            file_put_contents($outputPath, $report);
        } else {
            echo $report;
        }

        if ($this->options['check'] && !empty($this->violations)) {
            return 1;
        }

        return 0;
    }

    public function getViolations(): array
    {
        return $this->violations;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || (strlen($path) > 2 && $path[1] === ':')) {
            return str_replace('\\', '/', $path);
        }
        return $this->rootDir . '/' . ltrim(str_replace('\\', '/', $path), '/');
    }

    private function auditDirectory(string $dir): void
    {
        $entries = @scandir($dir);
        if (!is_array($entries)) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $filePath = str_replace('\\', '/', $dir . '/' . $entry);
            if ($this->isExcluded($filePath)) {
                continue;
            }
            if (is_dir($filePath)) {
                $this->auditDirectory($filePath);
            } elseif (is_file($filePath)) {
                $this->auditFile($filePath);
            }
        }
    }

    private function isExcluded(string $filePath): bool
    {
        $relative = substr($filePath, strlen($this->rootDir) + 1);
        foreach (self::EXCLUDED_DIRS as $excluded) {
            if (str_starts_with($relative, $excluded . '/') || $relative === $excluded) {
                return true;
            }
        }
        return false;
    }

    private function auditFile(string $filePath): void
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['php', 'html', 'twig', 'js'], true)) {
            return;
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            return;
        }

        $this->scannedFilesCount++;
        $relative = substr($filePath, strlen($this->rootDir) + 1);

        if (in_array($ext, ['php', 'html', 'twig'], true)) {
            $this->auditTemplateFile($relative, $content);
        } elseif ($ext === 'js') {
            $this->auditJsFile($relative, $content);
        }
    }

    private function auditTemplateFile(string $file, string $content): void
    {
        $isTemplateScope = str_starts_with($file, 'themes/')
            || str_starts_with($file, 'app/Form/')
            || str_starts_with($file, 'app/Table/')
            || str_starts_with($file, 'app/Http/Controllers/Admin/')
            || str_starts_with($file, 'app/Plugins/ThreadSeoPlugin/Services/')
            || str_contains($file, '/Resources/views/');

        if ($isTemplateScope) {
            if (preg_match_all('/<style\b/i', $content, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as $match) {
                    $this->addViolation($file, $this->offsetToLine($content, $match[1]), 'inline_style_tag', 'Inline <style> tags are prohibited');
                }
            }
            if (preg_match_all('/\sstyle\s*=\s*["\'][^"\']*["\']/i', $content, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as $match) {
                    $this->addViolation($file, $this->offsetToLine($content, $match[1]), 'inline_style_attr', 'Inline style attributes are prohibited');
                }
            }
            if (preg_match_all('/\son(?:click|change|submit|input|load|error)\s*=/i', $content, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as $match) {
                    $this->addViolation($file, $this->offsetToLine($content, $match[1]), 'inline_event_handler', 'Inline on* event handlers are prohibited');
                }
            }
        }

        if (str_starts_with($file, 'themes/')) {
            if (preg_match_all('/<script(?![^>]*\bsrc=)(?![^>]*type=["\']application\/ld\+json["\'])[^>]*>/i', $content, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as $match) {
                    $this->addViolation($file, $this->offsetToLine($content, $match[1]), 'inline_script', 'Inline executable <script> tags without src are prohibited');
                }
            }
        }

        if (str_starts_with($file, 'themes/') || str_starts_with($file, 'app/') || str_starts_with($file, 'extensions/')) {
            if (preg_match_all('/<!--(?!\[if).*?-->/s', $content, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as $match) {
                    $this->addViolation($file, $this->offsetToLine($content, $match[1]), 'html_comment', 'HTML comments are prohibited in templates');
                }
            }
        }

        if (str_contains($content, 'data-confirm=')) {
            $lines = explode("\n", $content);
            foreach ($lines as $idx => $line) {
                if (str_contains($line, '<form') && str_contains($line, 'data-confirm=')) {
                    $hasHelper = str_contains($line, 'confirmation_dataset(');
                    $hasAttributes = str_contains($line, 'data-endpoint=') && str_contains($line, 'data-method=') && str_contains($line, 'data-csrf=');
                    if (!$hasHelper && !$hasAttributes) {
                        $this->addViolation($file, $idx + 1, 'dataset_contract_missing', 'Confirmation form missing data-endpoint, data-method or data-csrf');
                    }
                }
            }
        }
    }

    private function auditJsFile(string $file, string $content): void
    {
        $isFirstPartyJs = str_starts_with($file, 'themes/')
            || str_starts_with($file, 'resources/assets/')
            || (str_starts_with($file, 'public/') && !str_starts_with($file, 'public/build/') && !str_starts_with($file, 'public/assets/dist/') && !str_starts_with($file, 'public/assets/vendor/'));

        if (!$isFirstPartyJs) {
            return;
        }

        if (preg_match_all('/\b(?:alert|confirm|prompt)\s*\(/', $content, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $match) {
                $this->addViolation($file, $this->offsetToLine($content, $match[1]), 'native_dialog', 'Native browser dialog (alert/confirm/prompt) used instead of SweetAlert2');
            }
        }
    }

    private function offsetToLine(string $content, int $offset): int
    {
        return substr_count(substr($content, 0, $offset), "\n") + 1;
    }

    private function addViolation(string $file, int $line, string $type, string $message): void
    {
        $this->violations[] = [
            'file' => $file,
            'line' => $line,
            'type' => $type,
            'message' => $message,
        ];
    }

    private function generateReport(): string
    {
        $format = $this->options['format'];
        if ($format === 'json') {
            return (string)json_encode([
                'scanned_files' => $this->scannedFilesCount,
                'total_violations' => count($this->violations),
                'violations' => $this->violations,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        if ($format === 'markdown') {
            $out = "# Inline Assets & Frontend Policy Audit Report\n\n";
            $out .= "- Scanned files: {$this->scannedFilesCount}\n";
            $out .= "- Total violations: " . count($this->violations) . "\n\n";
            if (empty($this->violations)) {
                $out .= "All scanned files comply with inline asset and frontend separation policies.\n";
                return $out;
            }
            $out .= "| File | Line | Type | Message |\n|---|---|---|---|\n";
            foreach ($this->violations as $v) {
                $out .= "| `{$v['file']}` | {$v['line']} | `{$v['type']}` | {$v['message']} |\n";
            }
            return $out;
        }

        $out = "Scanned files: {$this->scannedFilesCount}\n";
        $out .= "Total violations: " . count($this->violations) . "\n";
        if (empty($this->violations)) {
            $out .= "OK: No frontend inline asset violations found.\n";
            return $out;
        }
        foreach ($this->violations as $v) {
            $out .= " - [{$v['type']}] {$v['file']}:{$v['line']} - {$v['message']}\n";
        }
        return $out;
    }
}

if (php_sapi_name() === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    $options = [
        'format' => 'text',
        'output' => null,
        'check' => false,
        'path' => null,
    ];

    for ($i = 1; $i < $argc; $i++) {
        $arg = $argv[$i];
        if (str_starts_with($arg, '--format=')) {
            $fmt = substr($arg, 9);
            if (in_array($fmt, ['text', 'json', 'markdown'], true)) {
                $options['format'] = $fmt;
            }
        } elseif (str_starts_with($arg, '--output=')) {
            $options['output'] = substr($arg, 9);
        } elseif (str_starts_with($arg, '--path=')) {
            $options['path'] = substr($arg, 7);
        } elseif ($arg === '--check') {
            $options['check'] = true;
        } elseif ($arg === '--help' || $arg === '-h') {
            echo "Usage: php bin/audit-inline-assets.php [OPTIONS]\n";
            echo "Options:\n";
            echo "  --path=PATH               Target file or directory to scan\n";
            echo "  --format=text|json|markdown Output format (default: text)\n";
            echo "  --output=FILE_PATH        Write report to file\n";
            echo "  --check                   Exit 1 if any violations found\n";
            exit(0);
        }
    }

    $auditor = new InlineAssetsAuditor(dirname(__DIR__), $options);
    exit($auditor->run());
}
