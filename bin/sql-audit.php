<?php

declare(strict_types=1);

ini_set('memory_limit', '512M');

final class SqlAuditScanner
{
    private string $rootDir;
    private string $targetPath;
    private array $options;
    private array $results = [];
    private array $docMatches = [];
    private int $inspectedFilesCount = 0;
    private ?array $baselineData = null;

    private const EXCLUDED_DIRS = [
        'vendor',
        'node_modules',
        '.git',
        '.tools',
        'testsprite_tests',
        'storage',
        'services',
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

    private const ALLOWLISTED_CORE_FILES = [
        'app/Database/Query/SqlCompiler.php',
        'app/Database/Query/QueryExecutor.php',
        'app/Database/Query/QueryMutator.php',
        'app/Database/Query/Concerns/ExecutesQueries.php',
        'app/Database/Query/Concerns/HasJoinClauses.php',
        'app/Database/Query/Concerns/HasWhereClauses.php',
        'app/Database/Connection.php',
        'app/Database/PdoConnectionFactory.php',
        'app/Database/ConnectionRetryHandler.php',
        'app/Database/Dialects/SqliteDialect.php',
        'app/Database/Dialects/MariaDbDialect.php',
        'app/Database/Dialects/DialectFactory.php',
        'app/Database/Dialects/DialectInterface.php',
        'app/Database/Schema/Grammar.php',
        'app/Database/Schema/Schema.php',
        'app/Database/Schema/Blueprint.php',
        'app/Database/MemoryPdo.php',
        'app/Database/MemoryPdoStatement.php',
        'app/Database/ProfilingPdoStatement.php',
        'app/Database/CriteriaCompiler.php',
        'app/Database/TableGateway.php',
        'app/Database/TableCriteriaOperations.php',
        'app/Database/EntityPersister.php',
        'app/Database/EntityReader.php',
        'app/Database/EntityBulkPersister.php',
        'app/Database/EntityAggregateReader.php',
        'app/Database/DatabaseInspectionService.php',
        'app/Database/MigrationRunner.php',
        'app/Database/MigrationDatabase.php',
        'app/Database/Backup/DatabaseBackupManager.php',
        'app/Database/Backup/DatabaseRestoreManager.php',
        'app/Database/LiveMigration/SnapshotReplicator.php',
        'app/Database/LiveMigration/DataIntegrityVerifier.php',
        'app/Database/LiveMigration/ZeroDowntimeMigrationGateway.php',
        'framework/src/Adapter/State/DatabaseExtensionStateStore.php',
        'app/Installer/Services/DatabaseTester.php',
        'app/Infrastructure/Persistence/DatabaseExtensionOperationRepository.php',
        'app/Infrastructure/Persistence/DatabaseExtensionTrustStore.php',
        'app/Infrastructure/Persistence/DatabaseExtensionSelectionRepository.php',
        'app/Security/PermissionSynchronizer.php',
    ];

    public function __construct(string $rootDir, array $options = [])
    {
        $this->rootDir = rtrim(str_replace('\\', '/', $rootDir), '/');
        $this->options = array_merge([
            'format' => 'text',
            'output' => null,
            'check' => false,
            'check_new' => false,
            'baseline' => null,
            'path' => null,
        ], $options);

        $target = $this->options['path'] ?? $this->rootDir;
        if (!str_starts_with($target, '/') && !str_starts_with($target, '\\')) {
            $target = $this->rootDir . '/' . ltrim($target, '/');
        }
        $this->targetPath = rtrim(str_replace('\\', '/', $target), '/');

        if (!empty($this->options['baseline'])) {
            $this->loadBaseline($this->options['baseline']);
        }
    }

    private function loadBaseline(string $baselinePath): void
    {
        $path = $baselinePath;
        if (!str_starts_with($path, '/') && !str_starts_with($path, '\\')) {
            $path = $this->rootDir . '/' . ltrim($path, '/');
        }
        if (is_file($path)) {
            $content = (string)file_get_contents($path);
            $decoded = json_decode($content, true);
            if (is_array($decoded)) {
                $this->baselineData = $decoded;
            }
        }
    }

    public function run(): int
    {
        if (is_file($this->targetPath)) {
            $relPath = ltrim(substr($this->targetPath, strlen($this->rootDir)), '/');
            if (!$this->isExcluded($relPath)) {
                $this->inspectedFilesCount++;
                $this->analyzePhpFile($this->targetPath, $relPath);
            }
        } elseif (is_dir($this->targetPath)) {
            $this->scanDirectory($this->targetPath);
        }

        $report = $this->generateReport();

        if ($this->options['output']) {
            $outPath = $this->options['output'];
            if (!str_starts_with($outPath, '/') && !str_starts_with($outPath, '\\')) {
                $outPath = $this->rootDir . '/' . ltrim($outPath, '/');
            }
            $outDir = dirname($outPath);
            if (!is_dir($outDir)) {
                mkdir($outDir, 0777, true);
            }
            file_put_contents($outPath, $report);
        } else {
            echo $report;
        }

        if ($this->options['check_new']) {
            $newMatches = $this->getNewMatches();
            if (!empty($newMatches)) {
                return 1;
            }
        }

        if ($this->options['check']) {
            $violations = $this->getViolations();
            if (!empty($violations)) {
                return 1;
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
        return array_values(array_filter($this->results, static fn(array $item): bool => in_array($item['category'], [
            'business_service_raw_sql',
            'application_query',
            'raw_escape_hatch',
        ], true)));
    }

    public function getNewMatches(): array
    {
        if ($this->baselineData === null) {
            return [];
        }

        $baselineSignatures = [];
        $existingResults = $this->baselineData['results'] ?? [];
        foreach ($existingResults as $item) {
            $baselineSignatures[$this->computeSignature($item)] = true;
        }

        $newItems = [];
        foreach ($this->results as $item) {
            $sig = $this->computeSignature($item);
            if (!isset($baselineSignatures[$sig])) {
                $newItems[] = $item;
            }
        }

        return $newItems;
    }

    private function computeSignature(array $item): string
    {
        return ($item['file'] ?? '') . ':' . ($item['operation'] ?? '') . ':' . md5($item['snippet'] ?? '');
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

        $currentNamespace = '';
        $currentClass = '';
        $currentMethod = '';

        for ($i = 0; $i < $totalTokens; $i++) {
            $token = $tokens[$i];

            if (is_array($token)) {
                if ($token[0] === T_NAMESPACE) {
                    $currentNamespace = $this->extractQualifiedName($tokens, $i + 1);
                } elseif ($token[0] === T_CLASS || $token[0] === T_TRAIT || $token[0] === T_INTERFACE) {
                    $nextIdx = $this->getNextNonWhitespaceIndex($tokens, $i + 1);
                    if ($nextIdx !== null && is_array($tokens[$nextIdx]) && $tokens[$nextIdx][0] === T_STRING) {
                        $currentClass = ($currentNamespace !== '' ? $currentNamespace . '\\' : '') . $tokens[$nextIdx][1];
                    }
                } elseif ($token[0] === T_FUNCTION) {
                    $nextIdx = $this->getNextNonWhitespaceIndex($tokens, $i + 1);
                    if ($nextIdx !== null && is_array($tokens[$nextIdx]) && $tokens[$nextIdx][0] === T_STRING) {
                        $currentMethod = $tokens[$nextIdx][1];
                    }
                }
            }

            if (is_array($token) && ($token[0] === T_OBJECT_OPERATOR || (defined('T_NULLSAFE_OBJECT_OPERATOR') && $token[0] === T_NULLSAFE_OBJECT_OPERATOR))) {
                $nextTokenIdx = $this->getNextNonWhitespaceIndex($tokens, $i + 1);
                if ($nextTokenIdx !== null && is_array($tokens[$nextTokenIdx]) && $tokens[$nextTokenIdx][0] === T_STRING) {
                    $methodName = strtolower($tokens[$nextTokenIdx][1]);
                    $rawMethodNames = ['whereraw', 'selectraw', 'orderbyraw', 'havingraw', 'groupbyraw'];
                    $pdoMethodNames = ['prepare', 'exec', 'query'];

                    if (in_array($methodName, $rawMethodNames, true)) {
                        if (str_starts_with($relPath, 'app/Database/') || str_starts_with($relPath, 'tests/')) {
                            continue;
                        }
                        $line = $tokens[$nextTokenIdx][2];
                        $operation = 'QueryBuilder->' . $tokens[$nextTokenIdx][1];
                        $category = 'raw_escape_hatch';
                        $classMethod = ($currentClass !== '' ? $currentClass . '::' : '') . ($currentMethod !== '' ? $currentMethod : '(anonymous)');
                        $layer = $this->determineLayer($relPath);

                        $this->addMatch([
                            'finding_id' => $this->buildFindingId($relPath, $line, $operation, '->' . $tokens[$nextTokenIdx][1]),
                            'file' => $relPath,
                            'line' => $line,
                            'class_method' => $classMethod,
                            'layer' => $layer,
                            'operation' => $operation,
                            'table_candidates' => [],
                            'has_bindings' => true,
                            'driver_dependency' => 'agnostic',
                            'snippet' => '->' . $tokens[$nextTokenIdx][1] . '(...)',
                            'category' => $category,
                            'is_dynamic' => false,
                            'suggested_transformation' => 'Replace raw SQL clause with typed QueryBuilder expression or domain criteria.',
                            'risk' => 'medium',
                            'required_test' => 'Tests\\Unit\\Database\\QueryBuilderTest',
                        ]);
                        continue;
                    }

                    if (in_array($methodName, $pdoMethodNames, true)) {
                        $prevTokenIdx = $this->getPrevNonWhitespaceIndex($tokens, $i - 1);
                        $caller = '';
                        if ($prevTokenIdx !== null && is_array($tokens[$prevTokenIdx])) {
                            $caller = strtolower($tokens[$prevTokenIdx][1]);
                        }

                        if ($methodName === 'query' && in_array(ltrim($caller, '$'), ['entitystore', 'em', 'store', 'repository', 'tablegateway', 'gateway', 'table', 'builder', 'querybuilder', 'queryservice', 'discussionqueryservice'], true)) {
                            continue;
                        }

                        $parenIdx = $this->getNextNonWhitespaceIndex($tokens, $nextTokenIdx + 1);
                        if ($parenIdx !== null && $tokens[$parenIdx] === '(') {
                            $line = $tokens[$nextTokenIdx][2];
                            $operation = 'PDO->' . $tokens[$nextTokenIdx][1];
                            $category = $this->categorizeMatch($relPath, $operation, '');
                            $classMethod = ($currentClass !== '' ? $currentClass . '::' : '') . ($currentMethod !== '' ? $currentMethod : '(anonymous)');
                            $layer = $this->determineLayer($relPath);

                            $this->addMatch([
                                'finding_id' => $this->buildFindingId($relPath, $line, $operation, '->' . $tokens[$nextTokenIdx][1]),
                                'file' => $relPath,
                                'line' => $line,
                                'class_method' => $classMethod,
                                'layer' => $layer,
                                'operation' => $operation,
                                'table_candidates' => [],
                                'has_bindings' => $methodName === 'prepare',
                                'driver_dependency' => 'agnostic',
                                'snippet' => '->' . $tokens[$nextTokenIdx][1] . '(...)',
                                'category' => $category,
                                'is_dynamic' => false,
                                'suggested_transformation' => $this->suggestTransformation($category, $relPath, $operation),
                                'risk' => $this->determineRisk($category),
                                'required_test' => $this->determineRequiredTest($layer),
                            ]);
                        }
                    }
                }
            }

            if (is_array($token) && in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_START_HEREDOC], true)) {
                $content = $token[1];
                $line = $token[2];

                $sqlMatch = $this->detectSqlPattern($content);
                if ($sqlMatch !== null) {
                    $prevTokenIdx = $this->getPrevNonWhitespaceIndex($tokens, $i - 1);
                    if ($prevTokenIdx !== null && is_array($tokens[$prevTokenIdx]) && $tokens[$prevTokenIdx][0] === T_FUNCTION) {
                        continue;
                    }

                    $isDynamic = $this->checkIfDynamicQuery($tokens, $i);
                    $category = $this->categorizeMatch($relPath, $sqlMatch['operation'], $content);
                    $classMethod = ($currentClass !== '' ? $currentClass . '::' : '') . ($currentMethod !== '' ? $currentMethod : '(anonymous)');
                    $layer = $this->determineLayer($relPath);
                    $tables = $this->extractTableCandidates($content);
                    $hasBindings = str_contains($content, '?') || preg_match('/:[a-zA-Z_][a-zA-Z0-9_]*/', $content) === 1;
                    $driver = $this->detectDriverDependency($content);

                    $this->addMatch([
                        'finding_id' => $this->buildFindingId($relPath, $line, $sqlMatch['operation'], $content),
                        'file' => $relPath,
                        'line' => $line,
                        'class_method' => $classMethod,
                        'layer' => $layer,
                        'operation' => $sqlMatch['operation'],
                        'table_candidates' => $tables,
                        'has_bindings' => $hasBindings,
                        'driver_dependency' => $driver,
                        'snippet' => $this->truncateSnippet(trim($content, "'\"")),
                        'category' => $category,
                        'is_dynamic' => $isDynamic,
                        'suggested_transformation' => $this->suggestTransformation($category, $relPath, $sqlMatch['operation']),
                        'risk' => $this->determineRisk($category),
                        'required_test' => $this->determineRequiredTest($layer),
                    ]);
                }
            }
        }
    }

    private function extractQualifiedName(array $tokens, int $start): string
    {
        $name = '';
        $count = count($tokens);
        for ($i = $start; $i < $count; $i++) {
            $t = $tokens[$i];
            if (is_array($t) && in_array($t[0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NS_SEPARATOR], true)) {
                $name .= $t[1];
            } elseif ($t === ';') {
                break;
            }
        }
        return trim($name);
    }

    private function buildFindingId(string $relPath, int $line, string $operation, string $snippet): string
    {
        return 'sql_' . hash('crc32b', $relPath . ':' . $line . ':' . $operation . ':' . trim($snippet));
    }

    private function determineLayer(string $relPath): string
    {
        if (str_starts_with($relPath, 'database/migrations/')) {
            return 'migration';
        }
        if (str_starts_with($relPath, 'database/')) {
            return 'infrastructure';
        }
        if (str_starts_with($relPath, 'tests/')) {
            return 'test';
        }
        if (str_contains($relPath, '/Controllers/') || str_starts_with($relPath, 'app/Http/')) {
            return 'http';
        }
        if (str_starts_with($relPath, 'app/Console/') || str_starts_with($relPath, 'bin/')) {
            return 'cli';
        }
        if (str_contains($relPath, '/Domain/')) {
            return 'domain';
        }
        if (str_contains($relPath, '/Application/') || str_contains($relPath, '/Cqrs/')) {
            return 'application';
        }
        if (str_contains($relPath, '/Infrastructure/') || str_starts_with($relPath, 'app/Database/')) {
            return 'infrastructure';
        }
        return 'other';
    }

    private function determineRisk(string $category): string
    {
        return match ($category) {
            'business_service_raw_sql', 'application_query' => 'high',
            'raw_escape_hatch', 'repository_eligible_for_orm' => 'medium',
            'schema_migration', 'complex_reporting_query' => 'medium',
            default => 'low',
        };
    }

    private function determineRequiredTest(string $layer): string
    {
        return match ($layer) {
            'http' => 'Tests\\Feature\\ApiControllerTest',
            'application', 'domain' => 'Tests\\Unit\\Cqrs\\CommandTest',
            'cli' => 'Tests\\Feature\\ConsoleCommandTest',
            'migration' => 'Tests\\Architecture\\MigrationHistoryImmutabilityTest',
            default => 'Tests\\Integration\\DatabaseRepositoryIntegrationTest',
        };
    }

    private function extractTableCandidates(string $sql): array
    {
        $tables = [];
        if (preg_match_all('/\b(?:FROM|JOIN|INTO|UPDATE|TABLE)\s+[`"]?([a-zA-Z0-9_]+)[`"]?/i', $sql, $m)) {
            foreach ($m[1] as $table) {
                $t = strtolower($table);
                if (!in_array($t, ['select', 'where', 'set', 'values', 'if', 'exists', 'temporary'], true)) {
                    $tables[$t] = true;
                }
            }
        }
        return array_keys($tables);
    }

    private function detectDriverDependency(string $sql): string
    {
        if (preg_match('/\b(sqlite_master|sqlite_sequence|last_insert_rowid|PRAGMA)\b/i', $sql) === 1) {
            return 'sqlite';
        }
        if (preg_match('/\b(DUPLICATE KEY|AUTO_INCREMENT|ENGINE=InnoDB|NOW\(\))\b/i', $sql) === 1) {
            return 'mariadb';
        }
        return 'agnostic';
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
        if ($this->isHtmlContent($content) || str_starts_with($relPath, 'themes/') || str_starts_with($relPath, 'resources/views/') || str_ends_with($relPath, '.blade.php')) {
            return 'non_sql_match';
        }

        if (str_starts_with($relPath, 'database/migrations/')
            || str_contains(strtolower($relPath), '/migrations/')
            || str_starts_with($relPath, 'app/Database/Schema/')) {
            return 'schema_migration';
        }

        if ($operation === 'SQLITE_SPECIFIC' || str_contains($content, 'PRAGMA') || str_contains($content, 'sqlite_master') || str_contains($relPath, 'SqliteDialect')) {
            return 'sqlite_compat';
        }

        if (str_starts_with($relPath, 'tests/')) {
            return 'test';
        }

        if (str_starts_with($relPath, 'app/Database/') || in_array($relPath, self::ALLOWLISTED_CORE_FILES, true) || str_starts_with($relPath, 'framework/src/Adapter/Database/')) {
            return 'core_engine';
        }

        if (str_starts_with($relPath, 'database/')) {
            return 'repository_eligible_for_orm';
        }

        if (preg_match('/\bWITH\s+(?:RECURSIVE\s+)?[a-zA-Z0-9_]+\s+AS\b/i', $content) === 1 || preg_match('/\bOVER\s*\(/i', $content) === 1) {
            return 'complex_reporting_query';
        }

        if (str_contains($relPath, '/Infrastructure/Persistence/')
            || str_starts_with($relPath, 'app/Infrastructure/Persistence/')
            || str_contains($relPath, '/Infrastructure/Source/')
            || str_starts_with($relPath, 'extensions/official/migration_')
            || str_contains($relPath, '/Repositories/')
            || str_contains($relPath, '/Infrastructure/Storage/')
            || str_ends_with($relPath, 'QueryPort.php')
            || str_ends_with($relPath, 'CommandPort.php')
            || str_ends_with($relPath, 'Repository.php')) {
            return 'repository_eligible_for_orm';
        }

        if (str_contains($relPath, '/Application/')
            || str_contains($relPath, '/Services/')
            || str_contains($relPath, 'Controller')
            || str_starts_with($relPath, 'app/Console/')
            || str_contains($relPath, '/Listeners/')
            || str_contains($relPath, '/Events/')) {
            return 'business_service_raw_sql';
        }

        return 'application_query';
    }

    private function suggestTransformation(string $category, string $relPath, string $operation): string
    {
        return match ($category) {
            'business_service_raw_sql' => 'Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder.',
            'repository_eligible_for_orm' => 'Raw SQL in repository; migrate to EntityManager, TableGateway, or QueryBuilder API.',
            'complex_reporting_query' => 'Complex query with CTE or window function; requires QueryBuilder subquery/expression capabilities.',
            'core_engine' => 'Core database engine component; low-level execution permitted.',
            'schema_migration' => 'Database migration; migrate DDL to Schema and Blueprint builder.',
            'sqlite_compat' => 'SQLite compatibility layer; ensure isolation behind dialect interface.',
            'test' => 'Test fixture or test double; isolated to testing suite.',
            'non_sql_match' => 'Non-SQL pattern or template string; no transformation needed.',
            'raw_escape_hatch' => 'Replace raw SQL clause with typed QueryBuilder expression or domain criteria.',
            default => 'Migrate to central EntityManager or QueryBuilder API.',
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

    private function truncateSnippet(string $str, int $length = 80): string
    {
        $clean = preg_replace('/\s+/', ' ', $str);
        if (strlen($clean) <= $length) {
            return $clean;
        }
        return substr($clean, 0, $length - 3) . '...';
    }

    private function computeCategoryCounts(): array
    {
        $counts = [
            'core_engine' => 0,
            'schema_migration' => 0,
            'sqlite_compat' => 0,
            'test' => 0,
            'non_sql_match' => 0,
            'complex_reporting_query' => 0,
            'repository_eligible_for_orm' => 0,
            'raw_escape_hatch' => 0,
            'business_service_raw_sql' => 0,
            'application_query' => 0,
        ];

        foreach ($this->results as $r) {
            $cat = $r['category'] ?? 'non_sql_match';
            $counts[$cat] = ($counts[$cat] ?? 0) + 1;
        }

        return $counts;
    }

    private function generateReport(): string
    {
        return match ($this->options['format']) {
            'json' => $this->generateJsonReport(),
            'markdown' => $this->generateMarkdownReport(),
            'csv' => $this->generateCsvReport(),
            default => $this->generateTextReport(),
        };
    }

    private function generateTextReport(): string
    {
        $counts = $this->computeCategoryCounts();
        $violations = $this->getViolations();
        $newMatches = $this->getNewMatches();

        $out = "===============================================================================\n";
        $out .= "                  SQL INVENTORY AND ARCHITECTURAL AUDIT REPORT                  \n";
        $out .= "===============================================================================\n";
        $out .= sprintf("Inspected PHP files: %d\n", $this->inspectedFilesCount);
        $out .= sprintf("Total SQL/PDO matches: %d\n\n", count($this->results));
        $out .= "Category Breakdown:\n";
        $out .= sprintf("  - Core Engine (core_engine): %d\n", $counts['core_engine']);
        $out .= sprintf("  - Schema & Migrations (schema_migration): %d\n", $counts['schema_migration']);
        $out .= sprintf("  - SQLite Compatibility (sqlite_compat): %d\n", $counts['sqlite_compat']);
        $out .= sprintf("  - Tests (test): %d\n", $counts['test']);
        $out .= sprintf("  - Non-SQL / View string matches (non_sql_match): %d\n", $counts['non_sql_match']);
        $out .= sprintf("  - Complex Reporting Queries (complex_reporting_query): %d\n", $counts['complex_reporting_query']);
        $out .= sprintf("  - Repositories Eligible for ORM (repository_eligible_for_orm): %d\n", $counts['repository_eligible_for_orm']);
        $out .= sprintf("  - Raw SQL Escape Hatches (raw_escape_hatch): %d\n", $counts['raw_escape_hatch']);
        $out .= sprintf("  - [VIOLATION] Business Service Raw SQL (business_service_raw_sql): %d\n", $counts['business_service_raw_sql']);
        $out .= sprintf("  - [VIOLATION] Application Query (application_query): %d\n", $counts['application_query']);
        $out .= "-------------------------------------------------------------------------------\n\n";

        if ($this->options['baseline'] !== null) {
            $out .= sprintf("Baseline Comparison: %d new matches detected compared to baseline.\n", count($newMatches));
            if (!empty($newMatches)) {
                $out .= "New matches:\n";
                foreach ($newMatches as $m) {
                    $out .= sprintf("  + %s:%d [%s] %s\n", $m['file'], $m['line'], $m['category'], $m['operation']);
                }
                $out .= "\n";
            }
        }

        if (!empty($violations)) {
            $out .= sprintf("ATTENTION: %d architectural violations detected in service/controller/app layer!\n\n", count($violations));
            foreach ($violations as $r) {
                $out .= sprintf("  [VIOLATION] %s:%d\n", $r['file'], $r['line']);
                $out .= sprintf("              Op: %s | Dynamic: %s | Cat: %s\n", $r['operation'], $r['is_dynamic'] ? 'YES' : 'NO', $r['category']);
                $out .= sprintf("              Code: %s\n", $r['snippet']);
                $out .= sprintf("              Action: %s\n\n", $r['suggested_transformation']);
            }
            $out .= "-------------------------------------------------------------------------------\n";
        } else {
            $out .= "No direct service/controller SQL violations detected.\n\n";
        }

        $out .= "===============================================================================\n";
        return $out;
    }

    private function generateJsonReport(): string
    {
        $counts = $this->computeCategoryCounts();
        $violations = $this->getViolations();
        $newMatches = $this->getNewMatches();

        $payload = [
            'inspected_files' => $this->inspectedFilesCount,
            'total_matches' => count($this->results),
            'summary' => $counts,
            'violations_count' => count($violations),
            'new_matches_count' => count($newMatches),
            'results' => $this->results,
            'new_matches' => $newMatches,
            'documentation_matches' => $this->docMatches,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        return ($json !== false ? $json : '{}') . "\n";
    }

    private function generateMarkdownReport(): string
    {
        $counts = $this->computeCategoryCounts();
        $violations = $this->getViolations();
        $newMatches = $this->getNewMatches();

        $md = "# SQL Envanteri ve Mimari Denetim Raporu\n\n";
        $md .= sprintf("- **Inspected Files:** %d\n", $this->inspectedFilesCount);
        $md .= sprintf("- **Total SQL Matches:** %d\n", count($this->results));
        $md .= sprintf("- **Direct Service Violations:** %d\n", count($violations));
        if ($this->options['baseline'] !== null) {
            $md .= sprintf("- **New Matches vs Baseline:** %d\n", count($newMatches));
        }
        $md .= "\n## Category Breakdown\n\n";
        $md .= "| Category | Count | Status |\n";
        $md .= "|---|---|---|\n";
        $md .= sprintf("| Core Engine (`core_engine`) | %d | Permitted |\n", $counts['core_engine']);
        $md .= sprintf("| Schema & Migrations (`schema_migration`) | %d | Blueprint Migration Scope |\n", $counts['schema_migration']);
        $md .= sprintf("| SQLite Compatibility (`sqlite_compat`) | %d | Isolated Dialect |\n", $counts['sqlite_compat']);
        $md .= sprintf("| Tests (`test`) | %d | Isolated Test Suite |\n", $counts['test']);
        $md .= sprintf("| Non-SQL Matches (`non_sql_match`) | %d | Permitted |\n", $counts['non_sql_match']);
        $md .= sprintf("| Complex Reporting (`complex_reporting_query`) | %d | Requires QueryBuilder Subquery |\n", $counts['complex_reporting_query']);
        $md .= sprintf("| Repositories (`repository_eligible_for_orm`) | %d | ORM/QueryBuilder Target |\n", $counts['repository_eligible_for_orm']);
        $md .= sprintf("| Raw SQL Escape Hatches (`raw_escape_hatch`) | %d | Target for Typed Expressions |\n", $counts['raw_escape_hatch']);
        $srvStatus = $counts['business_service_raw_sql'] === 0 ? "Clean :white_check_mark:" : "Violation :x:";
        $md .= sprintf("| **Business Service Raw SQL (`business_service_raw_sql`)** | **%d** | **%s** |\n", $counts['business_service_raw_sql'], $srvStatus);
        $appStatus = $counts['application_query'] === 0 ? "Clean :white_check_mark:" : "Violation :x:";
        $md .= sprintf("| **Application Query (`application_query`)** | **%d** | **%s** |\n\n", $counts['application_query'], $appStatus);

        if (!empty($violations)) {
            $md .= "## Direct Business Service & Controller Violations\n\n";
            $md .= "| File | Line | Operation | Dynamic | Suggested Transformation |\n";
            $md .= "|---|---|---|---|---|\n";
            foreach ($violations as $r) {
                $dyn = $r['is_dynamic'] ? 'Yes' : 'No';
                $md .= sprintf("| `%s` | %d | `%s` | %s | %s |\n", $r['file'], $r['line'], $r['operation'], $dyn, $r['suggested_transformation']);
            }
            $md .= "\n";
        }

        $repoQueries = array_values(array_filter($this->results, static fn(array $item): bool => $item['category'] === 'repository_eligible_for_orm'));
        if (!empty($repoQueries)) {
            $md .= "## Repositories Eligible for ORM / QueryBuilder Migration\n\n";
            $md .= "| Finding ID | File | Line | Operation | Layer | Risk |\n";
            $md .= "|---|---|---|---|---|---|\n";
            foreach (array_slice($repoQueries, 0, 50) as $r) {
                $md .= sprintf("| `%s` | `%s` | %d | `%s` | %s | %s |\n", $r['finding_id'] ?? '', $r['file'], $r['line'], $r['operation'], $r['layer'] ?? '', $r['risk'] ?? '');
            }
            if (count($repoQueries) > 50) {
                $md .= sprintf("\n*(Showing first 50 of %d repository query instances)*\n\n", count($repoQueries));
            } else {
                $md .= "\n";
            }
        }

        if (!empty($this->docMatches)) {
            $md .= "## Documentation SQL References\n\n";
            $md .= sprintf("Total %d SQL keywords identified in documentation files.\n\n", count($this->docMatches));
        }

        return $md;
    }

    private function generateCsvReport(): string
    {
        $fp = fopen('php://temp', 'r+');
        if ($fp === false) {
            return '';
        }

        fputcsv($fp, ['finding_id', 'file', 'line', 'class_method', 'layer', 'operation', 'category', 'is_dynamic', 'risk', 'snippet', 'suggested_transformation']);

        foreach ($this->results as $r) {
            fputcsv($fp, [
                $r['finding_id'] ?? '',
                $r['file'] ?? '',
                $r['line'] ?? '',
                $r['class_method'] ?? '',
                $r['layer'] ?? '',
                $r['operation'] ?? '',
                $r['category'] ?? '',
                ($r['is_dynamic'] ?? false) ? '1' : '0',
                $r['risk'] ?? '',
                $r['snippet'] ?? '',
                $r['suggested_transformation'] ?? '',
            ]);
        }

        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);

        return $csv !== false ? $csv : '';
    }
}

if (php_sapi_name() === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    $options = [
        'format' => 'text',
        'output' => null,
        'check' => false,
        'check_new' => false,
        'baseline' => null,
        'path' => null,
    ];

    for ($i = 1; $i < $argc; $i++) {
        $arg = $argv[$i];
        if (str_starts_with($arg, '--format=')) {
            $fmt = substr($arg, 9);
            if (in_array($fmt, ['text', 'json', 'markdown', 'csv'], true)) {
                $options['format'] = $fmt;
            } else {
                fwrite(STDERR, "Invalid format: {$fmt}. Supported: text, json, markdown, csv\n");
                exit(2);
            }
        } elseif (str_starts_with($arg, '--output=')) {
            $options['output'] = substr($arg, 9);
        } elseif (str_starts_with($arg, '--path=')) {
            $options['path'] = substr($arg, 7);
        } elseif (str_starts_with($arg, '--baseline=')) {
            $options['baseline'] = substr($arg, 11);
        } elseif ($arg === '--check-new') {
            $options['check_new'] = true;
        } elseif ($arg === '--check') {
            $options['check'] = true;
        } elseif ($arg === '--help' || $arg === '-h') {
            echo "Usage: php bin/sql-audit.php [OPTIONS]\n";
            echo "Options:\n";
            echo "  --path=PATH                   Target file or directory to scan\n";
            echo "  --format=text|json|markdown|csv Output format (default: text)\n";
            echo "  --output=FILE_PATH            Write report to file\n";
            echo "  --baseline=FILE_PATH          Baseline JSON for regression checks\n";
            echo "  --check-new                   Exit 1 if new queries found vs baseline\n";
            echo "  --check                       Exit 1 if business service violations found\n";
            exit(0);
        } else {
            fwrite(STDERR, "Unknown parameter: {$arg}\n");
            exit(2);
        }
    }

    $scanner = new SqlAuditScanner(dirname(__DIR__), $options);
    exit($scanner->run());
}
