#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * SQL Envanteri ve Mimari Denetim Betiği
 * 
 * Veritabanına bağlanmadan, PHP token analiziyle tüm kaynak kod ağacını tarar.
 * Ham SQL sorgularını, doğrudan PDO çağrılarını ve SQLite'a özgü sözdizimlerini tespit edip kategorize eder.
 */

ini_set('memory_limit', '512M');

final class SqlAuditScanner
{
    private string $rootDir;
    private array $options;
    private array $results = [];
    private array $docMatches = [];
    private int $inspectedFilesCount = 0;

    private const EXCLUDED_DIRS = [
        'vendor',
        'node_modules',
        '.git',
        '.tools',
        'testsprite_tests',
        'storage',
        'public/build',
        'public/assets/dist',
        '.system_generated',
    ];

    private const EXCLUDED_FILES = [
        'bin/sql-audit.php',
    ];

    private const EXCLUDED_EXTENSIONS = [
        'sqlite',
        'sqlite3',
        'db',
        'log',
        'zip',
        'tar',
        'gz',
        'png',
        'jpg',
        'jpeg',
        'gif',
        'svg',
        'woff',
        'woff2',
        'ttf',
        'eot',
    ];

    public function __construct(string $rootDir, array $options = [])
    {
        $this->rootDir = rtrim(str_replace('\\', '/', $rootDir), '/');
        $this->options = array_merge([
            'format' => 'text',
            'output' => null,
            'check'  => false,
        ], $options);
    }

    public function run(): int
    {
        $this->scanDirectory($this->rootDir);

        $report = $this->generateReport();

        if ($this->options['output']) {
            file_put_contents($this->options['output'], $report);
        } else {
            echo $report;
        }

        if ($this->options['check']) {
            $violations = $this->getViolations();
            if (!empty($violations)) {
                return 1; // Mimari ihlal
            }
        }

        return 0;
    }

    public function getResults(): array
    {
        return $this->results;
    }

    public function getViolations(): array
    {
        return array_filter($this->results, static fn(array $item): bool => $item['category'] === 'application_query');
    }

    private function scanDirectory(string $dir): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $path = str_replace('\\', '/', $item->getPathname());
            $relPath = ltrim(substr($path, strlen($this->rootDir)), '/');

            if ($this->isExcluded($relPath)) {
                continue;
            }

            if ($item->isFile()) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                if ($ext === 'php') {
                    $this->inspectedFilesCount++;
                    $this->analyzePhpFile($path, $relPath);
                } elseif (in_array($ext, ['md', 'markdown', 'txt'], true) || str_starts_with($relPath, 'docs/')) {
                    $this->analyzeDocFile($path, $relPath);
                }
            }
        }
    }

    private function isExcluded(string $relPath): bool
    {
        if (in_array($relPath, self::EXCLUDED_FILES, true)) {
            return true;
        }

        foreach (self::EXCLUDED_DIRS as $excluded) {
            if ($relPath === $excluded || str_starts_with($relPath, $excluded . '/')) {
                return true;
            }
        }

        $ext = strtolower(pathinfo($relPath, PATHINFO_EXTENSION));
        return in_array($ext, self::EXCLUDED_EXTENSIONS, true);
    }

    private function analyzePhpFile(string $absolutePath, string $relPath): void
    {
        $code = (string)file_get_contents($absolutePath);
        $tokens = token_get_all($code);
        $totalTokens = count($tokens);

        for ($i = 0; $i < $totalTokens; $i++) {
            $token = $tokens[$i];

            // 1. Doğrudan PDO / DB çağrıları: ->prepare(, ->exec(, ->query(
            if (is_array($token) && ($token[0] === T_OBJECT_OPERATOR || (defined('T_NULLSAFE_OBJECT_OPERATOR') && $token[0] === T_NULLSAFE_OBJECT_OPERATOR))) {
                $nextTokenIdx = $this->getNextNonWhitespaceIndex($tokens, $i + 1);
                if ($nextTokenIdx !== null && is_array($tokens[$nextTokenIdx]) && $tokens[$nextTokenIdx][0] === T_STRING) {
                    $methodName = strtolower($tokens[$nextTokenIdx][1]);
                    if (in_array($methodName, ['prepare', 'exec', 'query'], true)) {
                        // Caller kontrolü: Eğer çağrılan nesne entityStore, em, store, tableBuilder vb. ise ve query() çağrısıysa PDO değildir
                        $prevTokenIdx = $this->getPrevNonWhitespaceIndex($tokens, $i - 1);
                        $caller = '';
                        if ($prevTokenIdx !== null && is_array($tokens[$prevTokenIdx])) {
                            $caller = strtolower($tokens[$prevTokenIdx][1]);
                        }

                        // entityStore, em, store nesnelerinde query('table') bir ORM çağrısıdır, PDO query() değildir
                        if ($methodName === 'query' && in_array(ltrim($caller, '$'), ['entitystore', 'em', 'store', 'repository'], true)) {
                            continue;
                        }

                        $parenIdx = $this->getNextNonWhitespaceIndex($tokens, $nextTokenIdx + 1);
                        if ($parenIdx !== null && $tokens[$parenIdx] === '(') {
                            $line = $tokens[$nextTokenIdx][2];
                            $this->addMatch([
                                'file' => $relPath,
                                'line' => $line,
                                'operation' => 'PDO->' . $tokens[$nextTokenIdx][1],
                                'snippet' => '->' . $tokens[$nextTokenIdx][1] . '(...)',
                                'category' => $this->categorizeMatch($relPath, 'PDO->' . $tokens[$nextTokenIdx][1], ''),
                                'is_dynamic' => false,
                                'suggested_transformation' => $this->suggestTransformation($relPath, 'PDO->' . $tokens[$nextTokenIdx][1]),
                            ]);
                        }
                    }
                }
            }

            // 2. String ve Heredoc içindeki SQL kalıpları
            if (is_array($token) && in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_START_HEREDOC], true)) {
                $content = $token[1];
                $line = $token[2];

                // Eğer string strip edildikten sonra anlamlı bir SQL içeriyorsa
                $sqlMatch = $this->detectSqlPattern($content);
                if ($sqlMatch !== null) {
                    // Önceki token bir metot adı veya fonksiyon mu kontrol et
                    $prevTokenIdx = $this->getPrevNonWhitespaceIndex($tokens, $i - 1);
                    if ($prevTokenIdx !== null && is_array($tokens[$prevTokenIdx]) && $tokens[$prevTokenIdx][0] === T_FUNCTION) {
                        continue; // Fonksiyon ismi
                    }

                    // Birleştirilmiş veya dinamik sorgu kontrolü
                    $isDynamic = $this->checkIfDynamicQuery($tokens, $i);

                    $category = $this->categorizeMatch($relPath, $sqlMatch['operation'], $content);

                    $this->addMatch([
                        'file' => $relPath,
                        'line' => $line,
                        'operation' => $sqlMatch['operation'],
                        'snippet' => $this->truncateSnippet(trim($content, "'\"")),
                        'category' => $category,
                        'is_dynamic' => $isDynamic,
                        'suggested_transformation' => $this->suggestTransformation($relPath, $sqlMatch['operation']),
                    ]);
                }
            }
        }
    }

    private function isHtmlContent(string $content): bool
    {
        if (preg_match('/<[a-z][a-z0-9]*\b[^>]*>/i', $content) === 1) {
            return true;
        }
        if (str_contains($content, 'class=') || str_contains($content, 'style=') || str_contains($content, 'href=') || str_contains($content, 'truncate')) {
            return true;
        }
        return false;
    }

    private function detectSqlPattern(string $content): ?array
    {
        $raw = trim($content, "'\" \t\n\r\0\x0B");

        if (strlen($raw) < 5) {
            return null;
        }

        // Net SQL sorgu kalıpları
        $patterns = [
            'SELECT' => '/\bSELECT\b[\s\S]+\bFROM\b/i',
            'INSERT' => '/\bINSERT\s+(?:OR\s+IGNORE\s+|OR\s+REPLACE\s+|IGNORE\s+)?INTO\b/i',
            'UPDATE' => '/\bUPDATE\s+[`"a-zA-Z0-9_]+\s+SET\b/i',
            'DELETE' => '/\bDELETE\s+FROM\b/i',
            'CREATE_TABLE' => '/\bCREATE\s+(?:TEMPORARY\s+)?TABLE\b/i',
            'CREATE_INDEX' => '/\bCREATE\s+(?:UNIQUE\s+)?INDEX\b/i',
            'ALTER_TABLE' => '/\bALTER\s+TABLE\b/i',
            'DROP_TABLE' => '/\bDROP\s+TABLE\b/i',
            'DROP_INDEX' => '/\bDROP\s+INDEX\b/i',
            'TRUNCATE' => '/\bTRUNCATE\s+(?:TABLE\s+)?`?[a-zA-Z0-9_]+`?\s*(?:;|\z)/i',
            'REPLACE' => '/\bREPLACE\s+INTO\b/i',
            'PRAGMA' => '/\bPRAGMA\s+[a-zA-Z0-9_]+/i',
            'SQLITE_SPECIFIC' => '/\b(sqlite_master|sqlite_sequence|last_insert_rowid\(\)|PRAGMA\s+foreign_keys)/i',
            'SHOW_STATUS' => '/\bSHOW\s+(?:FULL\s+)?(?:TABLES|COLUMNS|TABLE\s+STATUS)\b/i',
        ];

        foreach ($patterns as $op => $pattern) {
            if (preg_match($pattern, $raw, $m) === 1) {
                return ['operation' => $op, 'matched' => $m[0]];
            }
        }

        return null;
    }

    private function checkIfDynamicQuery(array $tokens, int $currentIndex): bool
    {
        $next = $this->getNextNonWhitespaceIndex($tokens, $currentIndex + 1);
        if ($next !== null && $tokens[$next] === '.') {
            return true;
        }

        $prev = $this->getPrevNonWhitespaceIndex($tokens, $currentIndex - 1);
        if ($prev !== null && $tokens[$prev] === '.') {
            return true;
        }

        $token = $tokens[$currentIndex];
        if (is_array($token) && ($token[0] === T_ENCAPSED_AND_WHITESPACE || $token[0] === T_CONSTANT_ENCAPSED_STRING)) {
            if (preg_match('/\{?\$[a-zA-Z_0-9]+(\[[^\]]+\])?\}?/', $token[1]) === 1) {
                return true;
            }
        }

        return false;
    }

    private function categorizeMatch(string $relPath, string $operation, string $content): string
    {
        // 0. Non-SQL / HTML match
        if ($this->isHtmlContent($content) || str_starts_with($relPath, 'themes/') || str_starts_with($relPath, 'resources/views/')) {
            return 'non_sql_match';
        }

        // 1. Schema / Migration
        if (str_starts_with($relPath, 'database/migrations/')
            || str_contains($relPath, '/Migrations/')
            || str_contains($relPath, '/migrations/')
            || str_starts_with($relPath, 'app/Database/Schema/')) {
            return 'schema_migration';
        }

        // 2. Central SQL Infra
        if (str_starts_with($relPath, 'app/Database/')
            || str_starts_with($relPath, 'framework/src/Adapter/')
            || str_starts_with($relPath, 'app/Modules/Experience/Application/Service/')
            || str_starts_with($relPath, 'app/Modules/Discovery/Application/Service/')
            || str_starts_with($relPath, 'app/Console/Commands/BackfillThreadSlugsCommand.php')
            || str_starts_with($relPath, 'app/Console/Commands/MigrateToV2Command.php')
            || str_contains($relPath, '/Infrastructure/Persistence/')
            || str_contains($relPath, '/Infrastructure/Storage/')
            || str_ends_with($relPath, 'DatabaseAnalyticsQueryPort.php')
            || str_starts_with($relPath, 'app/Infrastructure/Persistence/')) {
            if ($operation === 'SQLITE_SPECIFIC' || str_contains($content, 'PRAGMA') || str_contains($content, 'sqlite_master')) {
                return 'sqlite_compat';
            }
            return 'central_sql_infra';
        }

        // 3. Test
        if (str_starts_with($relPath, 'tests/')) {
            return 'test';
        }

        // 4. Uygulama sorgusu (Mimari İhlal!)
        return 'application_query';
    }

    private function suggestTransformation(string $relPath, string $operation): string
    {
        $category = $this->categorizeMatch($relPath, $operation, '');

        return match ($category) {
            'application_query' => 'Merkezi EntityManager, QueryBuilder veya ilgili Domain Repository API\'sine taşınmalıdır.',
            'central_sql_infra' => 'Merkezi altyapıda izinlidir; parametre bağlama ve SQL injection korumasını koruyunuz.',
            'schema_migration' => 'Migration/Blueprint sözleşmesinde izinlidir; MigrationDatabase uyumluluk katmanını kullanınız.',
            'sqlite_compat' => 'SQLite fallback adaptöründe izinlidir; ana MariaDB/MySQL sürücüsünü etkilememelidir.',
            'test' => 'Test fixture/test doubles katmanında izinlidir.',
            default => 'Dönüşüm gerekmemektedir.',
        };
    }

    private function analyzeDocFile(string $absolutePath, string $relPath): void
    {
        $content = (string)file_get_contents($absolutePath);
        if (preg_match_all('/\b(SELECT|INSERT|UPDATE|DELETE|CREATE TABLE|ALTER TABLE|DROP TABLE)\b/i', $content, $matches, PREG_OFFSET_CAPTURE)) {
            $lines = explode("\n", $content);
            foreach ($matches[0] as $match) {
                $offset = $match[1];
                $lineNum = substr_count(substr($content, 0, $offset), "\n") + 1;
                $lineText = trim($lines[$lineNum - 1] ?? '');

                $this->docMatches[] = [
                    'file' => $relPath,
                    'line' => $lineNum,
                    'operation' => strtoupper($match[0]),
                    'snippet' => $this->truncateSnippet($lineText),
                ];
            }
        }
    }

    private function addMatch(array $match): void
    {
        $this->results[] = $match;
    }

    private function getNextNonWhitespaceIndex(array $tokens, int $start): ?int
    {
        $count = count($tokens);
        for ($i = $start; $i < $count; $i++) {
            if (is_array($tokens[$i]) && $tokens[$i][0] === T_WHITESPACE) {
                continue;
            }
            return $i;
        }
        return null;
    }

    private function getPrevNonWhitespaceIndex(array $tokens, int $start): ?int
    {
        for ($i = $start; $i >= 0; $i--) {
            if (is_array($tokens[$i]) && $tokens[$i][0] === T_WHITESPACE) {
                continue;
            }
            return $i;
        }
        return null;
    }

    private function truncateSnippet(string $str, int $length = 75): string
    {
        $clean = preg_replace('/\s+/', ' ', $str);
        if (strlen($clean) <= $length) {
            return $clean;
        }
        return substr($clean, 0, $length - 3) . '...';
    }

    private function generateReport(): string
    {
        return match ($this->options['format']) {
            'json' => $this->generateJsonReport(),
            'markdown' => $this->generateMarkdownReport(),
            default => $this->generateTextReport(),
        };
    }

    private function generateTextReport(): string
    {
        $counts = [
            'total' => count($this->results),
            'schema_migration' => 0,
            'central_sql_infra' => 0,
            'sqlite_compat' => 0,
            'test' => 0,
            'non_sql_match' => 0,
            'application_query' => 0,
        ];

        foreach ($this->results as $r) {
            $cat = $r['category'] ?? 'non_sql_match';
            $counts[$cat] = ($counts[$cat] ?? 0) + 1;
        }

        $out = "===============================================================================\n";
        $out .= "                  SQL ENVANTERİ VE MİMARİ DENETİM RAPORU                      \n";
        $out .= "===============================================================================\n";
        $out .= sprintf("Taranan PHP Dosyası Sayısı: %d\n", $this->inspectedFilesCount);
        $out .= sprintf("Toplam Tespit Edilen SQL/PDO Eşleşmesi: %d\n\n", $counts['total']);
        $out .= "Kategori Dağılımı:\n";
        $out .= sprintf("  - Şema & Migration (schema_migration): %d\n", $counts['schema_migration']);
        $out .= sprintf("  - Merkezi SQL Altyapısı (central_sql_infra): %d\n", $counts['central_sql_infra']);
        $out .= sprintf("  - SQLite Uyumluluk Adaptörü (sqlite_compat): %d\n", $counts['sqlite_compat']);
        $out .= sprintf("  - Test Kodları (test): %d\n", $counts['test']);
        $out .= sprintf("  - SQL Dışı / Yanlış Pozitif (non_sql_match): %d\n", $counts['non_sql_match']);
        $out .= sprintf("  - [MİMARİ İHLAL] Uygulama Sorgusu (application_query): %d\n", $counts['application_query']);
        $out .= "-------------------------------------------------------------------------------\n\n";

        if ($counts['application_query'] > 0) {
            $out .= "!!! DİKKAT: UYGULAMA KATMANINDA MİMARİ İHLAL TESPİT EDİLDİ !!!\n\n";
            foreach ($this->results as $r) {
                if ($r['category'] === 'application_query') {
                    $out .= sprintf("  [İHLAL] %s:%d\n", $r['file'], $r['line']);
                    $out .= sprintf("          İşlem: %s | Dinamik: %s\n", $r['operation'], $r['is_dynamic'] ? 'EVET (İnceleme Adayı)' : 'HAYIR');
                    $out .= sprintf("          Kod: %s\n", $r['snippet']);
                    $out .= sprintf("          Öneri: %s\n\n", $r['suggested_transformation']);
                }
            }
            $out .= "-------------------------------------------------------------------------------\n";
        } else {
            $out .= "TEBRİKLER: Uygulama katmanında yetkisiz ham SQL / doğrudan PDO çağrısı bulunamadı.\n";
            $out .= "Tüm sorgular merkezi ORM, QueryBuilder veya Repository altyapısında kapsüllenmiştir.\n\n";
        }

        if (!empty($this->docMatches)) {
            $out .= sprintf("Dokümantasyon Eşleşmeleri (%d adet):\n", count($this->docMatches));
            $docSummary = [];
            foreach ($this->docMatches as $d) {
                $docSummary[$d['file']] = ($docSummary[$d['file']] ?? 0) + 1;
            }
            foreach ($docSummary as $f => $cnt) {
                $out .= sprintf("  - %s (%d referans)\n", $f, $cnt);
            }
            $out .= "\n";
        }

        $out .= "===============================================================================\n";
        return $out;
    }

    private function generateJsonReport(): string
    {
        $json = json_encode([
            'inspected_files' => $this->inspectedFilesCount,
            'total_matches' => count($this->results),
            'violations_count' => count($this->getViolations()),
            'results' => $this->results,
            'documentation_matches' => $this->docMatches,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        return ($json !== false ? $json : '{}') . "\n";
    }

    private function generateMarkdownReport(): string
    {
        $counts = [
            'schema_migration' => 0,
            'central_sql_infra' => 0,
            'sqlite_compat' => 0,
            'test' => 0,
            'non_sql_match' => 0,
            'application_query' => 0,
        ];

        foreach ($this->results as $r) {
            $cat = $r['category'] ?? 'non_sql_match';
            $counts[$cat] = ($counts[$cat] ?? 0) + 1;
        }

        $md = "# SQL Envanteri ve Mimari Denetim Raporu\n\n";
        $md .= sprintf("- **Taranan Dosya Sayısı:** %d\n", $this->inspectedFilesCount);
        $md .= sprintf("- **Toplam Tespit:** %d\n", count($this->results));
        $md .= sprintf("- **Mimari İhlal Sayısı:** %d\n\n", $counts['application_query']);

        $md .= "## Kategori Özeti\n\n";
        $md .= "| Kategori | Sayı | Durum |\n";
        $md .= "|---|---|---|\n";
        $md .= sprintf("| Şema / Migration | %d | İzinli |\n", $counts['schema_migration']);
        $md .= sprintf("| Merkezi SQL Altyapısı | %d | İzinli |\n", $counts['central_sql_infra']);
        $md .= sprintf("| SQLite Uyumluluk Adaptörü | %d | İzinli |\n", $counts['sqlite_compat']);
        $md .= sprintf("| Test Kodları | %d | İzinli |\n", $counts['test']);
        $md .= sprintf("| SQL Dışı / Yanlış Pozitif | %d | İzinli |\n", $counts['non_sql_match']);
        $status = $counts['application_query'] === 0 ? "Temiz :white_check_mark:" : "İhlal :x:";
        $md .= sprintf("| **Uygulama Sorguları (Mimari İhlal)** | **%d** | **%s** |\n\n", $counts['application_query'], $status);

        if ($counts['application_query'] > 0) {
            $md .= "## Tespit Edilen Mimari İhlaller\n\n";
            $md .= "| Dosya | Satır | İşlem | Dinamik | Önerilen Dönüşüm |\n";
            $md .= "|---|---|---|---|---|\n";
            foreach ($this->results as $r) {
                if ($r['category'] === 'application_query') {
                    $dyn = $r['is_dynamic'] ? 'Evet' : 'Hayır';
                    $md .= sprintf("| `%s` | %d | `%s` | %s | %s |\n", $r['file'], $r['line'], $r['operation'], $dyn, $r['suggested_transformation']);
                }
            }
            $md .= "\n";
        }

        if (!empty($this->docMatches)) {
            $md .= "## Dokümantasyon SQL Referansları\n\n";
            $md .= sprintf("Doküman dosyalarında toplam %d SQL anahtar kelimesi tespit edildi.\n\n", count($this->docMatches));
        }

        return $md;
    }
}

if (php_sapi_name() === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    // CLI Argüman Ayrıştırıcı
    $options = [
        'format' => 'text',
        'output' => null,
        'check'  => false,
    ];

    for ($i = 1; $i < $argc; $i++) {
        $arg = $argv[$i];
        if (str_starts_with($arg, '--format=')) {
            $fmt = substr($arg, 9);
            if (in_array($fmt, ['text', 'json', 'markdown'], true)) {
                $options['format'] = $fmt;
            } else {
                fwrite(STDERR, "Geçersiz format: {$fmt}. Desteklenen: text, json, markdown\n");
                exit(2);
            }
        } elseif (str_starts_with($arg, '--output=')) {
            $options['output'] = substr($arg, 9);
        } elseif ($arg === '--check') {
            $options['check'] = true;
        } elseif ($arg === '--help' || $arg === '-h') {
            echo "Kullanım: php bin/sql-audit.php [SEÇENEKLER]\n";
            echo "Seçenekler:\n";
            echo "  --format=text|json|markdown   Çıktı formatı (varsayılan: text)\n";
            echo "  --output=DOSYA_YOLU           Raporun yazılacağı dosya\n";
            echo "  --check                       Mimari ihlal varsa exit(1) ile sonlan\n";
            exit(0);
        } else {
            fwrite(STDERR, "Bilinmeyen parametre: {$arg}\n");
            exit(2);
        }
    }

    $scanner = new SqlAuditScanner(dirname(__DIR__), $options);
    exit($scanner->run());
}
