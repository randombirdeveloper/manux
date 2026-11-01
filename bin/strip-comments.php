<?php

declare(strict_types=1);

ini_set('memory_limit', '512M');

final class CommentStripper
{
    private string $rootDir;
    private array $options;
    private array $violations = [];
    private array $modifiedFiles = [];
    private int $scannedCount = 0;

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
        'scratch',
    ];

    private const EXCLUDED_FILES = [
        'bin/strip-comments.php',
    ];

    public function __construct(string $rootDir, array $options = [])
    {
        $this->rootDir = rtrim(str_replace('\\', '/', $rootDir), '/');
        $this->options = array_merge([
            'path' => null,
            'check' => false,
            'write' => false,
            'dry-run' => false,
            'format' => 'text',
        ], $options);
    }

    public function run(): int
    {
        $target = $this->options['path'] !== null
            ? $this->resolvePath($this->options['path'])
            : $this->rootDir;

        if (is_file($target)) {
            $this->processFile($target);
        } elseif (is_dir($target)) {
            $this->processDirectory($target);
        } else {
            fwrite(STDERR, "Target path does not exist: {$target}\n");
            return 2;
        }

        $this->renderReport();

        if ($this->options['check'] && !empty($this->violations)) {
            return 1;
        }

        return 0;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || (strlen($path) > 2 && $path[1] === ':')) {
            return str_replace('\\', '/', $path);
        }
        return $this->rootDir . '/' . ltrim(str_replace('\\', '/', $path), '/');
    }

    private function processDirectory(string $dir): void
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
                $this->processDirectory($filePath);
            } elseif (is_file($filePath)) {
                $this->processFile($filePath);
            }
        }
    }

    private function isExcluded(string $filePath): bool
    {
        $relative = substr($filePath, strlen($this->rootDir) + 1);
        if (in_array($relative, self::EXCLUDED_FILES, true)) {
            return true;
        }
        foreach (self::EXCLUDED_DIRS as $excluded) {
            if (str_starts_with($relative, $excluded . '/') || $relative === $excluded) {
                return true;
            }
        }
        return false;
    }

    private function processFile(string $filePath): void
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['php', 'js', 'mjs', 'cjs', 'css', 'html', 'twig', 'sh'], true)) {
            return;
        }

        $relative = substr($filePath, strlen($this->rootDir) + 1);
        $originalContent = file_get_contents($filePath);
        if ($originalContent === false) {
            return;
        }

        $this->scannedCount++;
        $strippedContent = $this->stripContent($originalContent, $ext, $relative);

        if ($strippedContent !== $originalContent) {
            if ($this->options['write']) {
                if ($ext === 'php') {
                    if (!$this->validatePhpSyntax($strippedContent)) {
                        fwrite(STDERR, "Syntax error detected in proposed PHP strip for: {$relative}. Skipping write.\n");
                        return;
                    }
                }
                file_put_contents($filePath, $strippedContent);
                $this->modifiedFiles[] = $relative;
            }
        }
    }

    private function stripContent(string $content, string $ext, string $relative): string
    {
        return match ($ext) {
            'php' => $this->stripPhp($content, $relative),
            'js', 'mjs', 'cjs' => $this->stripJs($content, $relative),
            'css' => $this->stripCss($content, $relative),
            'html', 'twig' => $this->stripHtml($content, $relative),
            'sh' => $this->stripShell($content, $relative),
            default => $content,
        };
    }

    private function stripPhp(string $content, string $relative): string
    {
        $tokens = token_get_all($content);
        $result = '';

        foreach ($tokens as $token) {
            if (is_array($token)) {
                $type = $token[0];
                $text = $token[1];
                $line = $token[2];

                if ($type === T_COMMENT || $type === T_DOC_COMMENT) {
                    if (str_starts_with($text, '#!')) {
                        $result .= $text;
                        continue;
                    }
                    $this->violations[] = [
                        'file' => $relative,
                        'line' => $line,
                        'type' => 'php_comment',
                        'snippet' => trim(substr($text, 0, 80)),
                    ];
                    continue;
                }

                if ($type === T_INLINE_HTML) {
                    if (preg_match_all('/<!--(?!\[if).*?-->/s', $text, $matches, PREG_OFFSET_CAPTURE)) {
                        foreach ($matches[0] as $match) {
                            $matchLine = $line + substr_count(substr($text, 0, $match[1]), "\n");
                            $this->violations[] = [
                                'file' => $relative,
                                'line' => $matchLine,
                                'type' => 'html_comment',
                                'snippet' => trim(substr($match[0], 0, 80)),
                            ];
                        }
                        $text = (string)preg_replace('/<!--(?!\[if).*?-->/s', '', $text);
                    }
                    $result .= $text;
                    continue;
                }

                $result .= $text;
            } else {
                $result .= $token;
            }
        }

        return $this->formatWhitespace($result);
    }

    private function stripJs(string $code, string $relative): string
    {
        $len = strlen($code);
        $result = '';
        $i = 0;
        $state = 'code';
        $lastToken = '';

        while ($i < $len) {
            $c = $code[$i];
            $next = $i + 1 < $len ? $code[$i + 1] : '';

            if ($state === 'code') {
                if ($c === "'") {
                    $state = 'single_str';
                    $result .= $c;
                    $i++;
                } elseif ($c === '"') {
                    $state = 'double_str';
                    $result .= $c;
                    $i++;
                } elseif ($c === '`') {
                    $state = 'template_str';
                    $result .= $c;
                    $i++;
                } elseif ($c === '/' && $next === '/') {
                    $startLine = $this->offsetToLine($code, $i);
                    $commentText = '';
                    $i += 2;
                    while ($i < $len && $code[$i] !== "\n") {
                        $commentText .= $code[$i];
                        $i++;
                    }
                    $this->violations[] = [
                        'file' => $relative,
                        'line' => $startLine,
                        'type' => 'js_line_comment',
                        'snippet' => trim(substr($commentText, 0, 80)),
                    ];
                } elseif ($c === '/' && $next === '*') {
                    $startLine = $this->offsetToLine($code, $i);
                    $commentText = '';
                    $i += 2;
                    while ($i < $len && !($code[$i] === '*' && ($i + 1 < $len && $code[$i + 1] === '/'))) {
                        $commentText .= $code[$i];
                        $i++;
                    }
                    $i += 2;
                    $this->violations[] = [
                        'file' => $relative,
                        'line' => $startLine,
                        'type' => 'js_block_comment',
                        'snippet' => trim(substr($commentText, 0, 80)),
                    ];
                } elseif ($c === '/') {
                    $prev = trim($lastToken);
                    $isRegex = ($prev === '' || preg_match('/[=(!?:;,\[{>&|+~^*%-]$/', $prev) === 1 || in_array($prev, [
                        'return', 'case', 'throw', 'yield', 'await', 'typeof', 'void', 'delete', 'instanceof', 'in'
                    ], true));

                    if ($isRegex) {
                        $state = 'regex';
                        $result .= $c;
                        $i++;
                    } else {
                        $result .= $c;
                        $lastToken = '/';
                        $i++;
                    }
                } else {
                    $result .= $c;
                    if (!ctype_space($c)) {
                        if (ctype_alnum($c) || $c === '_' || $c === '$') {
                            if (ctype_alnum(substr($lastToken, -1)) || substr($lastToken, -1) === '_') {
                                $lastToken .= $c;
                            } else {
                                $lastToken = $c;
                            }
                        } else {
                            $lastToken = $c;
                        }
                    }
                    $i++;
                }
            } elseif ($state === 'single_str') {
                $result .= $c;
                if ($c === '\\') {
                    $result .= $next;
                    $i += 2;
                } elseif ($c === "'") {
                    $state = 'code';
                    $lastToken = "'";
                    $i++;
                } else {
                    $i++;
                }
            } elseif ($state === 'double_str') {
                $result .= $c;
                if ($c === '\\') {
                    $result .= $next;
                    $i += 2;
                } elseif ($c === '"') {
                    $state = 'code';
                    $lastToken = '"';
                    $i++;
                } else {
                    $i++;
                }
            } elseif ($state === 'template_str') {
                $result .= $c;
                if ($c === '\\') {
                    $result .= $next;
                    $i += 2;
                } elseif ($c === '`') {
                    $state = 'code';
                    $lastToken = '`';
                    $i++;
                } else {
                    $i++;
                }
            } elseif ($state === 'regex') {
                $result .= $c;
                if ($c === '\\') {
                    $result .= $next;
                    $i += 2;
                } elseif ($c === '[') {
                    $i++;
                    while ($i < $len && $code[$i] !== ']') {
                        if ($code[$i] === '\\') {
                            $result .= '\\' . ($code[$i + 1] ?? '');
                            $i += 2;
                        } else {
                            $result .= $code[$i];
                            $i++;
                        }
                    }
                    if ($i < $len) {
                        $result .= ']';
                        $i++;
                    }
                } elseif ($c === '/') {
                    $state = 'code';
                    $lastToken = '/';
                    $i++;
                } else {
                    $i++;
                }
            }
        }

        return $this->formatWhitespace($result);
    }

    private function stripCss(string $code, string $relative): string
    {
        $len = strlen($code);
        $result = '';
        $i = 0;
        $state = 'code';

        while ($i < $len) {
            $c = $code[$i];
            $next = $i + 1 < $len ? $code[$i + 1] : '';

            if ($state === 'code') {
                if ($c === "'") {
                    $state = 'single_str';
                    $result .= $c;
                    $i++;
                } elseif ($c === '"') {
                    $state = 'double_str';
                    $result .= $c;
                    $i++;
                } elseif ($c === '/' && $next === '*') {
                    $startLine = $this->offsetToLine($code, $i);
                    $commentText = '';
                    $i += 2;
                    while ($i < $len && !($code[$i] === '*' && ($i + 1 < $len && $code[$i + 1] === '/'))) {
                        $commentText .= $code[$i];
                        $i++;
                    }
                    $i += 2;
                    $this->violations[] = [
                        'file' => $relative,
                        'line' => $startLine,
                        'type' => 'css_comment',
                        'snippet' => trim(substr($commentText, 0, 80)),
                    ];
                } else {
                    $result .= $c;
                    $i++;
                }
            } elseif ($state === 'single_str') {
                $result .= $c;
                if ($c === '\\') {
                    $result .= $next;
                    $i += 2;
                } elseif ($c === "'") {
                    $state = 'code';
                    $i++;
                } else {
                    $i++;
                }
            } elseif ($state === 'double_str') {
                $result .= $c;
                if ($c === '\\') {
                    $result .= $next;
                    $i += 2;
                } elseif ($c === '"') {
                    $state = 'code';
                    $i++;
                } else {
                    $i++;
                }
            }
        }

        return $this->formatWhitespace($result);
    }

    private function stripHtml(string $code, string $relative): string
    {
        if (preg_match_all('/<!--(?!\[if).*?-->/s', $code, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $match) {
                $line = $this->offsetToLine($code, $match[1]);
                $this->violations[] = [
                    'file' => $relative,
                    'line' => $line,
                    'type' => 'html_comment',
                    'snippet' => trim(substr($match[0], 0, 80)),
                ];
            }
            $code = (string)preg_replace('/<!--(?!\[if).*?-->/s', '', $code);
        }

        return $this->formatWhitespace($code);
    }

    private function stripShell(string $code, string $relative): string
    {
        $lines = explode("\n", $code);
        $cleanLines = [];

        foreach ($lines as $idx => $line) {
            $trimmed = trim($line);
            if ($idx === 0 && str_starts_with($trimmed, '#!')) {
                $cleanLines[] = $line;
                continue;
            }

            if (str_starts_with($trimmed, '#')) {
                $this->violations[] = [
                    'file' => $relative,
                    'line' => $idx + 1,
                    'type' => 'sh_comment',
                    'snippet' => trim(substr($trimmed, 0, 80)),
                ];
                continue;
            }

            $cleanLines[] = $line;
        }

        return $this->formatWhitespace(implode("\n", $cleanLines));
    }

    private function formatWhitespace(string $content): string
    {
        $lines = explode("\n", $content);
        $trimmedLines = array_map(static fn(string $line): string => rtrim($line), $lines);
        $output = implode("\n", $trimmedLines);
        $output = (string)preg_replace("/\n{3,}/", "\n\n", $output);
        if ($output === "\n" || $output === '') {
            return '';
        }
        return rtrim($output) . "\n";
    }

    private function validatePhpSyntax(string $code): bool
    {
        $tmp = tempnam(sys_get_temp_dir(), 'manux_syntax_');
        if ($tmp === false) {
            return false;
        }
        file_put_contents($tmp, $code);
        $output = [];
        $exitCode = 0;
        exec('php -l ' . escapeshellarg($tmp) . ' 2>&1', $output, $exitCode);
        unlink($tmp);
        return $exitCode === 0;
    }

    private function offsetToLine(string $content, int $offset): int
    {
        return substr_count(substr($content, 0, $offset), "\n") + 1;
    }

    private function renderReport(): void
    {
        if ($this->options['format'] === 'json') {
            echo json_encode([
                'scanned_files' => $this->scannedCount,
                'violations_count' => count($this->violations),
                'violations' => $this->violations,
                'modified_files' => $this->modifiedFiles,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
            return;
        }

        echo "===============================================================================\n";
        echo "                    COMMENT AUDITOR & STRIPPER REPORT                          \n";
        echo "===============================================================================\n";
        echo "Inspected files: {$this->scannedCount}\n";
        echo "Total comment occurrences detected: " . count($this->violations) . "\n";
        if (!empty($this->modifiedFiles)) {
            echo "Files modified: " . count($this->modifiedFiles) . "\n";
            foreach ($this->modifiedFiles as $mod) {
                echo "  - [CLEANED] {$mod}\n";
            }
        }

        if (!empty($this->violations)) {
            echo "-------------------------------------------------------------------------------\n";
            echo "Detected Comments:\n";
            foreach ($this->violations as $v) {
                echo "  Line {$v['line']}: [{$v['type']}] {$v['file']}\n";
                echo "       {$v['snippet']}\n";
            }
            echo "-------------------------------------------------------------------------------\n";
        } else {
            echo "Status: CLEAN. Zero comment violations found.\n";
        }
        echo "===============================================================================\n";
    }
}

$shortopts = '';
$longopts = [
    'path::',
    'check',
    'write',
    'dry-run',
    'format::',
    'help',
];

$cliOptions = getopt($shortopts, $longopts);

if (isset($cliOptions['help'])) {
    echo "Usage: php bin/strip-comments.php [options]\n";
    echo "Options:\n";
    echo "  --path=<path>       Inspect/clean specific file or directory\n";
    echo "  --check             Exit with code 1 if any comments detected\n";
    echo "  --write             Safely strip comments and rewrite files\n";
    echo "  --dry-run           Inspect only without modifying files\n";
    echo "  --format=text|json  Output format (default: text)\n";
    exit(0);
}

$rootDir = dirname(__DIR__);
$options = [
    'path' => $cliOptions['path'] ?? null,
    'check' => isset($cliOptions['check']),
    'write' => isset($cliOptions['write']) && !isset($cliOptions['dry-run']),
    'dry-run' => isset($cliOptions['dry-run']),
    'format' => $cliOptions['format'] ?? 'text',
];

$stripper = new CommentStripper($rootDir, $options);
exit($stripper->run());
