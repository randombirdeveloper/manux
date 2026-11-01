<?php

declare(strict_types=1);

namespace App\Console\Audit;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

final class UnlocalizedTextAuditor
{
    private string $rootDir;
    private array $options;
    private array $validTranslationKeys = [];
    private array $allowlistText = [];
    private array $allowlistAttr = [];
    private array $allowlistForm = [];
    private array $findings = [];
    private int $inspectedFilesCount = 0;

    private const EXCLUDED_DIRS = [
        'vendor',
        'node_modules',
        '.git',
        'storage',
        'public/build',
        'public/assets',
        'public/themes',
        'public/plugins',
        'public/test',
        '.system_generated',
        'scratch',
        'test-results',
        'playwright-report',
    ];

    private const EXCLUDED_FILES = [
        'bin/localize-urls.php',
        'bin/audit-unlocalized-text.php',
        'bin/sql-audit.php',
        'bin/build-assets.php',
        'tests/Fixtures/hardcoded_text_allowlist.php',
        'routes.manifest.json',
    ];

    private const TARGET_EXTENSIONS = [
        'php',
        'js',
        'html',
    ];

    public function __construct(string $rootDir, array $options = [])
    {
        $this->rootDir = rtrim(str_replace('\\', '/', $rootDir), '/');
        $this->options = array_merge([
            'scan' => true,
            'json' => false,
            'strict' => false,
            'category' => '',
            'path' => '',
        ], $options);

        $this->loadSnapshotsAndAllowlists();
    }

    public function run(): int
    {
        $targetPath = $this->rootDir;
        if (!empty($this->options['path'])) {
            $custom = $this->rootDir . '/' . ltrim((string)$this->options['path'], '/');
            if (is_dir($custom) || is_file($custom)) {
                $targetPath = $custom;
            }
        }

        if (is_file($targetPath)) {
            $this->scanFile($targetPath);
        } else {
            $this->scanDirectory($targetPath);
        }

        if ($this->options['json']) {
            $this->renderJson();
        } else {
            $this->renderConsole();
        }

        if ($this->options['strict'] && !empty($this->findings)) {
            return 1;
        }

        return 0;
    }

    private function loadSnapshotsAndAllowlists(): void
    {
        $snapshotPath = $this->rootDir . '/tests/Fixtures/snapshots/translation_snapshot.json';
        if (is_file($snapshotPath)) {
            $data = json_decode((string)file_get_contents($snapshotPath), true);
            if (is_array($data) && isset($data['en']) && is_array($data['en'])) {
                $this->validTranslationKeys = $this->flattenKeys($data['en']);
            }
        }

        $extraLangDirs = array_merge(
            [$this->rootDir . '/lang/en'],
            glob($this->rootDir . '/extensions/*/*/resources/lang/en') ?: []
        );
        foreach ($extraLangDirs as $langDir) {
            foreach (glob($langDir . '/*.php') ?: [] as $langFile) {
                $group = pathinfo($langFile, PATHINFO_FILENAME);
                try {
                    $loaded = require $langFile;
                    if (is_array($loaded)) {
                        $this->validTranslationKeys = array_merge(
                            $this->validTranslationKeys,
                            $this->flattenKeys($loaded, $group)
                        );
                    }
                } catch (\Throwable) {
                }
            }
        }

        $allowlistPath = $this->rootDir . '/tests/Fixtures/hardcoded_text_allowlist.php';
        if (is_file($allowlistPath)) {
            $al = \App\Core\FileLoader::load('fixtures.hardcoded_text_allowlist');
            if (is_array($al)) {
                $this->allowlistText = array_flip($al['template_text'] ?? []);
                $this->allowlistAttr = array_flip($al['template_attribute'] ?? []);
                $this->allowlistForm = array_flip($al['form_literal'] ?? []);
            }
        }
    }

    private function flattenKeys(array $nested, string $prefix = ''): array
    {
        $result = [];
        foreach ($nested as $key => $value) {
            $fullKey = $prefix === '' ? (string)$key : "{$prefix}.{$key}";
            if (is_array($value)) {
                $result = array_merge($result, $this->flattenKeys($value, $fullKey));
            } else {
                $result[$fullKey] = true;
            }
        }
        return $result;
    }

    private function scanDirectory(string $dir): void
    {
        $entries = @scandir($dir);
        if (!is_array($entries)) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = str_replace('\\', '/', $dir . '/' . $entry);
            $relPath = ltrim(substr($path, strlen($this->rootDir)), '/');

            if ($this->isExcluded($relPath)) {
                continue;
            }

            if (is_dir($path)) {
                $this->scanDirectory($path);
                continue;
            }

            if (is_file($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (!in_array($ext, self::TARGET_EXTENSIONS, true)) {
                    continue;
                }

                $this->scanFile($path);
            }
        }
    }

    private function isExcluded(string $relPath): bool
    {
        if (in_array($relPath, self::EXCLUDED_FILES, true)) {
            return true;
        }

        if (str_contains($relPath, '/tests/') || str_starts_with($relPath, 'tests/')) {
            return true;
        }

        if (str_contains($relPath, '/lang/') || str_starts_with($relPath, 'lang/')) {
            return true;
        }

        if (str_contains($relPath, '/Resources/lang/')) {
            return true;
        }

        foreach (self::EXCLUDED_DIRS as $excludedDir) {
            if (str_starts_with($relPath, $excludedDir . '/') || $relPath === $excludedDir) {
                return true;
            }
        }

        return false;
    }

    private function scanFile(string $fullPath): void
    {
        $content = file_get_contents($fullPath);
        if ($content === false || $content === '') {
            return;
        }

        $this->inspectedFilesCount++;
        $relPath = ltrim(substr(str_replace('\\', '/', $fullPath), strlen($this->rootDir)), '/');
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        if ($ext === 'php') {
            $this->scanPhpFile($relPath, $content);
        } elseif ($ext === 'js') {
            $this->scanJsFile($relPath, $content);
        }
    }

    private function scanPhpFile(string $relPath, string $content): void
    {
        $tokens = token_get_all($content);
        $lines = explode("\n", $content);

        $this->auditTranslationCalls($relPath, $tokens);

        $isTemplate = str_contains($relPath, 'themes/') || str_contains($relPath, 'views/') || str_contains($relPath, 'Resources/views/');
        if ($isTemplate) {
            $this->auditTemplateInlineHtml($relPath, $tokens);
        }

        $isComponentOrController = str_contains($relPath, 'Components/') || str_contains($relPath, 'Navigation/') || str_contains($relPath, 'Controllers/') || str_contains($relPath, 'Table/');
        if ($isComponentOrController) {
            $this->auditComponentLiterals($relPath, $tokens, $lines);
        }

        $this->auditPhpUserFacingMessages($relPath, $lines);
    }

    private function auditTranslationCalls(string $relPath, array $tokens): void
    {
        $tokenCount = count($tokens);
        for ($i = 0; $i < $tokenCount; $i++) {
            $token = $tokens[$i];
            $isTransCall = false;

            if (is_array($token) && $token[0] === T_STRING && $token[1] === '__') {
                $isTransCall = true;
            } elseif (is_array($token) && $token[0] === T_STRING && ($token[1] === 'trans' || $token[1] === 'transChoice')) {
                $prevIdx = $i - 1;
                while ($prevIdx >= 0 && is_array($tokens[$prevIdx]) && $tokens[$prevIdx][0] === T_WHITESPACE) {
                    $prevIdx--;
                }
                if ($prevIdx >= 0 && is_array($tokens[$prevIdx]) && $tokens[$prevIdx][0] === T_OBJECT_OPERATOR) {
                    $isTransCall = true;
                }
            }

            if (!$isTransCall) {
                continue;
            }

            $nextIdx = $i + 1;
            while ($nextIdx < $tokenCount && is_array($tokens[$nextIdx]) && $tokens[$nextIdx][0] === T_WHITESPACE) {
                $nextIdx++;
            }

            if ($nextIdx < $tokenCount && $tokens[$nextIdx] === '(') {
                $argIdx = $nextIdx + 1;
                while ($argIdx < $tokenCount && is_array($tokens[$argIdx]) && $tokens[$argIdx][0] === T_WHITESPACE) {
                    $argIdx++;
                }

                if ($argIdx < $tokenCount && is_array($tokens[$argIdx]) && $tokens[$argIdx][0] === T_CONSTANT_ENCAPSED_STRING) {
                    $keyString = trim($tokens[$argIdx][1], "'\"");
                    $lineNum = $tokens[$argIdx][2];

                    if (
                        !isset($this->validTranslationKeys[$keyString]) &&
                        !str_starts_with($keyString, 'routes.') &&
                        !str_starts_with($keyString, 'plugins.') &&
                        !str_starts_with($keyString, 'plugin.') &&
                        !str_contains($keyString, '$') &&
                        !empty($this->validTranslationKeys)
                    ) {
                        $this->findings[] = [
                            'file' => $relPath,
                            'line' => $lineNum,
                            'category' => 'translation_key_parity',
                            'severity' => 'error',
                            'text' => $keyString,
                            'snippet' => "__('{$keyString}')",
                            'message' => 'Undefined translation key not found in catalog snapshot.',
                        ];
                    }
                }
            }
        }
    }

    private function auditTemplateInlineHtml(string $relPath, array $tokens): void
    {
        $inlineHtml = '';
        foreach ($tokens as $token) {
            if (is_array($token) && $token[0] === T_INLINE_HTML) {
                $inlineHtml .= $token[1];
            }
        }

        if ($inlineHtml === '') {
            return;
        }

        if (preg_match_all('/>\s*([^<]*[A-Za-zÀ-ÿ][^<]*)\s*</u', $inlineHtml, $textMatches)) {
            foreach ($textMatches[1] as $rawCandidate) {
                $candidate = trim(html_entity_decode((string)$rawCandidate, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if (
                    $candidate !== '' &&
                    preg_match('/[A-Za-zÀ-ÿ]{2,}/u', $candidate) &&
                    !isset($this->allowlistText[$candidate]) &&
                    !preg_match('/^[{}\[\]:;#%@&*+=\/<>]+$/', $candidate) &&
                    !str_contains($candidate, 'fa-') &&
                    !preg_match('/^[a-z0-9_.-]+$/', $candidate)
                ) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => 1,
                        'category' => 'template_text',
                        'severity' => 'warning',
                        'text' => $candidate,
                        'snippet' => '>' . mb_substr($candidate, 0, 80) . '<',
                        'message' => 'Hardcoded visible prose found inside HTML template tag.',
                    ];
                }
            }
        }

        if (preg_match_all('/\b(?:placeholder|title|aria-label|aria-description|alt|data-confirm|data-empty-text)\s*=\s*(["\'])(.*?)\1/isu', $inlineHtml, $attrMatches)) {
            foreach ($attrMatches[2] as $rawAttr) {
                $candidate = trim(html_entity_decode((string)$rawAttr, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if (
                    $candidate !== '' &&
                    preg_match('/[A-Za-zÀ-ÿ]{2,}/u', $candidate) &&
                    !isset($this->allowlistAttr[$candidate]) &&
                    !str_contains($candidate, 'fa-') &&
                    !preg_match('/^[a-z0-9_.-]+$/', $candidate) &&
                    !str_starts_with($candidate, 'http')
                ) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => 1,
                        'category' => 'template_attribute',
                        'severity' => 'warning',
                        'text' => $candidate,
                        'snippet' => 'attribute="' . mb_substr($candidate, 0, 60) . '"',
                        'message' => 'Hardcoded visible attribute text found in template.',
                    ];
                }
            }
        }
    }

    private function auditComponentLiterals(string $relPath, array $tokens, array $lines): void
    {
        foreach ($lines as $lineIndex => $line) {
            $lineNum = $lineIndex + 1;
            $trimmed = trim($line);

            if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*') || str_starts_with($trimmed, '/*') || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (preg_match('/["\'](?:\{?\$[a-zA-Z0-9_]+\}?\s*(?:üye|kullanıcı|konu|mesaj|yorum|member|topic|post|user|thema|beitrag)|[0-9]+\s*(?:üye|kullanıcı|konu|mesaj|yorum|member|topic|post|user|thema|beitrag))["\']/iu', $line, $m)) {
                $this->findings[] = [
                    'file' => $relPath,
                    'line' => $lineNum,
                    'category' => 'component_literal',
                    'severity' => 'warning',
                    'text' => $m[0],
                    'snippet' => $trimmed,
                    'message' => 'Hardcoded counted noun label in component output.',
                ];
            }

            if (preg_match('/\$(?:tr|en|de)Months\s*=\s*\[/i', $line, $m)) {
                $this->findings[] = [
                    'file' => $relPath,
                    'line' => $lineNum,
                    'category' => 'component_literal',
                    'severity' => 'warning',
                    'text' => $m[0],
                    'snippet' => $trimmed,
                    'message' => 'Hardcoded month array in component/view instead of localized date helper.',
                ];
            }

            if (preg_match('/===?\s*[\'"](Aktif Üyeler|Active Members|Aktive Mitglieder)[\'"]/u', $line, $m)) {
                $this->findings[] = [
                    'file' => $relPath,
                    'line' => $lineNum,
                    'category' => 'component_literal',
                    'severity' => 'warning',
                    'text' => $m[1],
                    'snippet' => $trimmed,
                    'message' => 'Hardcoded title comparison in component.',
                ];
            }

            if (preg_match('/(?:->addStatCard|\baddStatCard)\s*\(\s*[\'"]([A-ZÇĞİÖŞÜ][A-Za-z0-9\s,\.!\?\'\-_ğüşıöçĞÜŞİÖÇ]+)[\'"]/u', $line, $m)) {
                $this->findings[] = [
                    'file' => $relPath,
                    'line' => $lineNum,
                    'category' => 'component_literal',
                    'severity' => 'warning',
                    'text' => $m[1],
                    'snippet' => $trimmed,
                    'message' => 'Hardcoded stat card title in component/builder.',
                ];
            }
        }
    }

    private function auditPhpUserFacingMessages(string $relPath, array $lines): void
    {
        foreach ($lines as $lineIndex => $line) {
            $lineNum = $lineIndex + 1;
            $trimmed = trim($line);

            if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*') || str_starts_with($trimmed, '/*') || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (preg_match('/\[\s*[\'"](?:error|message|success|warning|hint)[\'"]\s*=>\s*[\'"]([A-ZÇĞİÖŞÜ][A-Za-z0-9\s,\.!\?\'\-_ğüşıöçĞÜŞİÖÇ]+)[\'"]/u', $line, $m)) {
                $val = $m[1];
                if (
                    !preg_match('/^[a-z0-9_]+(?:\.[a-z0-9_]+)+$/', $val) &&
                    !preg_match('/^[A-Z0-9_-]+$/', $val) &&
                    !str_starts_with($val, '/') &&
                    !str_starts_with($val, 'http') &&
                    strlen($val) > 4
                ) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'php_user_message',
                        'severity' => 'warning',
                        'text' => $val,
                        'snippet' => $trimmed,
                        'message' => 'Hardcoded user-facing message payload in response array.',
                    ];
                }
            }

            if (preg_match('/(?:\$_SESSION\[[\'"]flash_(?:error|success|warning|info)[\'"]\]|flash\([\'"][a-z]+[\'"]\s*,\s*)\s*=\s*[\'"]([A-Za-z0-9\s,\.!\?\'\-_ğüşıöçĞÜŞİÖÇ]+)[\'"]/u', $line, $m)) {
                $val = $m[1];
                if (!preg_match('/^[a-z0-9_]+(?:\.[a-z0-9_]+)+$/', $val) && strlen($val) > 3) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'php_user_message',
                        'severity' => 'warning',
                        'text' => $val,
                        'snippet' => $trimmed,
                        'message' => 'Hardcoded flash notification message in session.',
                    ];
                }
            }

            if (
                str_contains($relPath, 'Controller') &&
                preg_match('/throw\s+new\s+[a-zA-Z0-9_\\\\]*(?:Exception|BadRequestException|UnauthorizedException|ForbiddenException)\s*\(\s*[\'"]([A-ZÇĞİÖŞÜ][A-Za-z0-9\s,\.!\?\'\-_ğüşıöçĞÜŞİÖÇ]+)[\'"]/u', $line, $m)
            ) {
                $val = $m[1];
                if (!preg_match('/^[a-z0-9_]+(?:\.[a-z0-9_]+)+$/', $val) && str_contains($val, ' ')) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'php_user_message',
                        'severity' => 'warning',
                        'text' => $val,
                        'snippet' => $trimmed,
                        'message' => 'Hardcoded user-visible exception prose in controller.',
                    ];
                }
            }
        }
    }

    private function scanJsFile(string $relPath, string $content): void
    {
        $lines = explode("\n", $content);

        foreach ($lines as $lineIndex => $line) {
            $lineNum = $lineIndex + 1;
            $trimmed = trim($line);

            if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*') || str_starts_with($trimmed, '/*')) {
                continue;
            }

            if (preg_match('/(?:alert|confirm|prompt)\s*\(\s*[\'"`]([^\'"`]{3,})[\'"`]\s*\)/u', $line, $m)) {
                $val = $m[1];
                if (preg_match('/[A-Za-zÀ-ÿ]{3,}/u', $val) && !str_starts_with($val, 'http') && !str_starts_with($val, '/')) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'js_dialog_and_fallback',
                        'severity' => 'warning',
                        'text' => $val,
                        'snippet' => $trimmed,
                        'message' => 'Hardcoded browser dialog (alert/confirm/prompt) string.',
                    ];
                }
            }

            if (preg_match('/(?:title|text|html|confirmButtonText|cancelButtonText|inputPlaceholder)\s*:\s*(?:[^|]+\|\|\s*)?[\'"]([A-ZÇĞİÖŞÜ][A-Za-z0-9\s,\.!\?\'\-_ğüşıöçĞÜŞİÖÇ]{3,})[\'"]/u', $line, $m)) {
                $val = $m[1];
                if (!in_array($val, ['GET', 'POST', 'PUT', 'DELETE', 'JSON', 'HTML', 'True', 'False', 'None'], true)) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'js_dialog_and_fallback',
                        'severity' => 'warning',
                        'text' => $val,
                        'snippet' => $trimmed,
                        'message' => 'Hardcoded notification/Swal dialog string.',
                    ];
                }
            }

            if (preg_match('/\|\|\s*[\'"]([A-ZÇĞİÖŞÜ][A-Za-z0-9\s,\.!\?\'\-_ğüşıöçĞÜŞİÖÇ]{4,})[\'"]/u', $line, $m)) {
                $val = $m[1];
                if (
                    !in_array($val, ['POST', 'JSON', 'TRUE', 'FALSE', 'NULL', 'SUCCESS', 'FAILED'], true) &&
                    !str_starts_with($val, 'HTTP') &&
                    str_contains($val, ' ')
                ) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'js_dialog_and_fallback',
                        'severity' => 'warning',
                        'text' => $val,
                        'snippet' => $trimmed,
                        'message' => 'Hardcoded user-visible fallback string literal in JavaScript.',
                    ];
                }
            }
        }
    }

    private function renderConsole(): void
    {
        echo "\033[1;36m========================================================\033[0m\n";
        echo "\033[1;36m       Unlocalized & Hardcoded Text Audit Scanner        \033[0m\n";
        echo "\033[1;36m========================================================\033[0m\n\n";

        echo "Indexed translation snapshot keys: \033[1;32m" . count($this->validTranslationKeys) . "\033[0m\n";
        echo "Inspected project files:           \033[1;33m{$this->inspectedFilesCount}\033[0m\n";
        echo "Total unlocalized findings:        \033[1;" . (empty($this->findings) ? "32m0" : "31m" . count($this->findings)) . "\033[0m\n\n";

        if (empty($this->findings)) {
            echo "\033[1;32m[OK] Zero unlocalized hardcoded text found across all scanned files!\033[0m\n\n";
            return;
        }

        $byCategory = [];
        foreach ($this->findings as $f) {
            $cat = $f['category'];
            $byCategory[$cat] = ($byCategory[$cat] ?? 0) + 1;
        }

        echo "Findings breakdown:\n";
        foreach ($byCategory as $cat => $count) {
            echo "  {$cat}: \033[1;31m{$count}\033[0m\n";
        }
        echo "\n";

        $byFile = [];
        foreach ($this->findings as $f) {
            $byFile[$f['file']][] = $f;
        }

        foreach ($byFile as $file => $items) {
            echo "\033[1;34m" . $file . "\033[0m (" . count($items) . " occurrences)\n";
            foreach ($items as $item) {
                echo "  Line \033[1;33m" . str_pad((string)$item['line'], 4) . "\033[0m ";
                echo "\033[1;31m[{$item['category']}]\033[0m ";
                echo "\033[0;31m\"" . $item['text'] . "\"\033[0m\n";
                echo "    \033[0;37m" . $item['snippet'] . "\033[0m\n";
            }
            echo "\n";
        }
    }

    private function renderJson(): void
    {
        echo json_encode([
            'inspected_files' => $this->inspectedFilesCount,
            'indexed_keys' => count($this->validTranslationKeys),
            'findings_count' => count($this->findings),
            'findings' => $this->findings,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }
}

$opts = getopt('', ['scan', 'json', 'strict', 'category::', 'path::']);

$rootDir = dirname(__DIR__);
if (file_exists($rootDir . '/vendor/autoload.php')) {
    require_once $rootDir . '/vendor/autoload.php';
}
$options = [
    'scan' => isset($opts['scan']) || !isset($opts['json']),
    'json' => isset($opts['json']),
    'strict' => isset($opts['strict']),
    'category' => $opts['category'] ?? '',
    'path' => $opts['path'] ?? '',
];

$auditor = new UnlocalizedTextAuditor($rootDir, $options);
$exitCode = $auditor->run();
exit($exitCode);
