<?php

declare(strict_types=1);

namespace App\Console\Audit;

ini_set('memory_limit', '1024M');

if (file_exists(dirname(__DIR__, 2) . '/vendor/autoload.php')) {
    require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
} elseif (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';
}

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

final class StringLiteralAuditor
{
    private string $rootDir;
    private array $options;
    private array $findings = [];
    private array $rawInventory = [];
    private array $allowlist = [];
    private array $universalEndpoints = [];
    private array $universalServices = [];
    private array $universalDefaults = [];
    private array $translationKeys = [];
    private array $namedRoutes = [];
    private int $inspectedFilesCount = 0;
    private int $scanErrorsCount = 0;
    private array $fingerprintOccurrenceMap = [];

    public const CAT_LOCALIZABLE_TEXT = 'localizable_text';
    public const CAT_ACCESSIBILITY_TEXT = 'accessibility_text';
    public const CAT_API_USER_MESSAGE = 'api_user_message';
    public const CAT_MAIL_OR_NOTIFICATION_TEXT = 'mail_or_notification_text';
    public const CAT_CLI_TEXT = 'cli_text';
    public const CAT_STRUCTURED_LOG_EVENT = 'structured_log_event';
    public const CAT_INTERNAL_ROUTE = 'internal_route';
    public const CAT_EXTERNAL_SERVICE_ENDPOINT = 'external_service_endpoint';
    public const CAT_CREDENTIAL_OR_SECRET = 'credential_or_secret';
    public const CAT_ROLE_NAME_DEPENDENCY = 'role_name_dependency';
    public const CAT_CAPABILITY_OR_PERMISSION = 'capability_or_permission';
    public const CAT_BUSINESS_STATE = 'business_state';
    public const CAT_RUNTIME_SETTING = 'runtime_setting';
    public const CAT_PROTOCOL_CONSTANT = 'protocol_constant';
    public const CAT_DATABASE_IDENTIFIER = 'database_identifier';
    public const CAT_CODE_IDENTIFIER = 'code_identifier';
    public const CAT_TEST_FIXTURE = 'test_fixture';
    public const CAT_HISTORICAL_MIGRATION = 'historical_migration';
    public const CAT_GENERATED_OR_VENDOR = 'generated_or_vendor';
    public const CAT_SCAN_ERROR = 'scan_error';

    public const ALL_CATEGORIES = [
        self::CAT_LOCALIZABLE_TEXT,
        self::CAT_ACCESSIBILITY_TEXT,
        self::CAT_API_USER_MESSAGE,
        self::CAT_MAIL_OR_NOTIFICATION_TEXT,
        self::CAT_CLI_TEXT,
        self::CAT_STRUCTURED_LOG_EVENT,
        self::CAT_INTERNAL_ROUTE,
        self::CAT_EXTERNAL_SERVICE_ENDPOINT,
        self::CAT_CREDENTIAL_OR_SECRET,
        self::CAT_ROLE_NAME_DEPENDENCY,
        self::CAT_CAPABILITY_OR_PERMISSION,
        self::CAT_BUSINESS_STATE,
        self::CAT_RUNTIME_SETTING,
        self::CAT_PROTOCOL_CONSTANT,
        self::CAT_DATABASE_IDENTIFIER,
        self::CAT_CODE_IDENTIFIER,
        self::CAT_TEST_FIXTURE,
        self::CAT_HISTORICAL_MIGRATION,
        self::CAT_GENERATED_OR_VENDOR,
        self::CAT_SCAN_ERROR,
    ];

    public const STATUS_COMPLIANT = 'compliant';
    public const STATUS_VIOLATION = 'violation';
    public const STATUS_REVIEW_REQUIRED = 'review_required';
    public const STATUS_EXCLUDED = 'excluded';

    public const SEV_CRITICAL = 'critical';
    public const SEV_HIGH = 'high';
    public const SEV_MEDIUM = 'medium';
    public const SEV_LOW = 'low';
    public const SEV_INFO = 'info';

    public const TARGET_TRANSLATION_KEY = 'translation_key';
    public const TARGET_NAMED_ROUTE = 'named_route';
    public const TARGET_ENUM = 'enum';
    public const TARGET_DATABASE_RECORD = 'database_record';
    public const TARGET_CONFIG = 'config';
    public const TARGET_SECRET_STORE = 'secret_store';
    public const TARGET_BACKED_ENUM = 'backed_enum';
    public const TARGET_UNIVERSAL_CATALOG = 'universal_catalog';
    public const TARGET_NONE = 'none';

    private const EXCLUDED_DIRS = [
        'vendor',
        'node_modules',
        '.git',
        'storage',
        'public/build',
        'public/assets',
        'public/test',
        'dist',
        '.system_generated',
        'scratch',
    ];

    private const EXCLUDED_FILES = [
        'bin/audit-string-literals.php',
        'bin/audit-unlocalized-text.php',
        'bin/localize-urls.php',
        'bin/sql-audit.php',
        'bin/build-assets.php',
        'tests/Fixtures/hardcoded_text_allowlist.php',
        'config/literal-allowlist.php',
        'composer.lock',
        'package-lock.json',
    ];

    private const FORBIDDEN_ALLOWLIST_CATEGORIES = [
        self::CAT_LOCALIZABLE_TEXT,
        self::CAT_ACCESSIBILITY_TEXT,
        self::CAT_ROLE_NAME_DEPENDENCY,
        self::CAT_INTERNAL_ROUTE,
        self::CAT_CREDENTIAL_OR_SECRET,
    ];

    private const EXTENSION_MAP = [
        'php' => 'php',
        'js' => 'javascript',
        'mjs' => 'javascript',
        'cjs' => 'javascript',
        'ts' => 'typescript',
        'html' => 'html',
        'htm' => 'html',
        'twig' => 'twig',
        'json' => 'json',
        'yaml' => 'yaml',
        'yml' => 'yaml',
        'xml' => 'xml',
        'sh' => 'shell',
        'bash' => 'shell',
        'sql' => 'sql',
        'env' => 'env',
    ];

    private const HTTP_METHODS = [
        'GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS', 'HEAD', 'CONNECT', 'TRACE'
    ];

    private const MIME_TYPES = [
        'application/json', 'application/xml', 'application/x-www-form-urlencoded',
        'multipart/form-data', 'text/html', 'text/plain', 'text/css', 'text/javascript',
        'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml',
        'application/octet-stream', 'application/pdf', 'application/zip'
    ];

    private const FORBIDDEN_ROLE_PATTERNS = [
        'super_admin', 'superadmin', 'admin', 'administrator', 'moderator', 'mod', 'guest', 'member', 'banned', 'vip'
    ];

    private const SECRET_KEYWORDS = [
        'password', 'secret', 'api_key', 'apikey', 'private_key', 'access_token', 'auth_token', 'bearer', 'client_secret', 'app_key'
    ];

    public function __construct(string $rootDir, array $options = [])
    {
        $this->rootDir = rtrim(str_replace('\\', '/', $rootDir), '/');
        $this->options = array_merge([
            'json' => false,
            'markdown' => false,
            'csv' => false,
            'sarif' => false,
            'raw' => false,
            'violations' => false,
            'strict' => false,
            'include_comments' => false,
            'context' => false,
            'category' => '',
            'severity' => '',
            'status' => '',
            'owner' => '',
            'path' => '',
            'scope' => 'runtime',
            'baseline' => '',
            'format' => 'text',
        ], $options);

        if ($this->options['json']) {
            $this->options['format'] = 'json';
        } elseif ($this->options['markdown']) {
            $this->options['format'] = 'markdown';
        } elseif ($this->options['csv']) {
            $this->options['format'] = 'csv';
        } elseif ($this->options['sarif']) {
            $this->options['format'] = 'sarif';
        }

        $this->loadCatalogs();
        $this->loadAllowlist();
    }

    private function loadCatalogs(): void
    {
        $endpointsFile = $this->rootDir . '/resources/i18n/universal/endpoints.php';
        if (file_exists($endpointsFile)) {
            $this->universalEndpoints = (array)require $endpointsFile;
        }

        $servicesFile = $this->rootDir . '/resources/i18n/universal/services.php';
        if (file_exists($servicesFile)) {
            $this->universalServices = (array)require $servicesFile;
        }

        $defaultsFile = $this->rootDir . '/resources/i18n/universal/defaults.php';
        if (file_exists($defaultsFile)) {
            $this->universalDefaults = (array)require $defaultsFile;
        }

        $snapshotPath = $this->rootDir . '/tests/Fixtures/snapshots/translation_snapshot.json';
        if (file_exists($snapshotPath)) {
            $data = json_decode((string)file_get_contents($snapshotPath), true);
            if (is_array($data) && isset($data['en']) && is_array($data['en'])) {
                $this->flattenKeys($data['en'], '', $this->translationKeys);
            }
        }

        $langDir = $this->rootDir . '/lang/en';
        if (is_dir($langDir)) {
            foreach (scandir($langDir) ?: [] as $file) {
                if (str_ends_with($file, '.php')) {
                    $group = substr($file, 0, -4);
                    $arr = (array)@require $langDir . '/' . $file;
                    $this->flattenKeys($arr, $group, $this->translationKeys);
                }
            }
        }

        $manifestPath = $this->rootDir . '/routes.manifest.json';
        if (file_exists($manifestPath)) {
            $data = json_decode((string)file_get_contents($manifestPath), true);
            if (is_array($data)) {
                $this->namedRoutes = $data;
            }
        }
    }

    private function flattenKeys(array $array, string $prefix, array &$results): void
    {
        foreach ($array as $key => $value) {
            $fullKey = $prefix !== '' ? "{$prefix}.{$key}" : (string)$key;
            if (is_array($value)) {
                $this->flattenKeys($value, $fullKey, $results);
            } else {
                $results[$fullKey] = true;
            }
        }
    }

    private function loadAllowlist(): void
    {
        $allowlistFiles = [
            $this->rootDir . '/config/literal-allowlist.php',
            $this->rootDir . '/tests/Fixtures/hardcoded_text_allowlist.php',
        ];

        foreach ($allowlistFiles as $file) {
            if (!file_exists($file)) {
                continue;
            }
            $entries = (array)require $file;
            foreach ($entries as $key => $meta) {
                if (is_array($meta) && isset($meta['category'])) {
                    if (in_array($meta['category'], self::FORBIDDEN_ALLOWLIST_CATEGORIES, true)) {
                        continue;
                    }
                    if (!empty($meta['expires_at']) && strtotime($meta['expires_at']) < time()) {
                        continue;
                    }
                    $this->allowlist[(string)$key] = $meta;
                } elseif (is_string($meta)) {
                    $this->allowlist[(string)$meta] = [
                        'category' => self::CAT_PROTOCOL_CONSTANT,
                        'rationale' => 'Legacy allowlist entry',
                        'owner' => 'system',
                    ];
                } elseif (is_array($meta)) {
                    foreach ($meta as $subKey => $subVal) {
                        if (is_string($subVal)) {
                            $this->allowlist[(string)$subVal] = [
                                'category' => self::CAT_PROTOCOL_CONSTANT,
                                'rationale' => (string)$key,
                                'owner' => 'system',
                            ];
                        }
                    }
                }
            }
        }
    }

    public function run(): int
    {
        $targetPath = $this->options['path'] !== '' ? $this->rootDir . '/' . ltrim($this->options['path'], '/') : $this->rootDir;

        if (is_file($targetPath)) {
            $this->scanFile($targetPath);
        } elseif (is_dir($targetPath)) {
            $this->scanDirectory($targetPath);
        }

        $report = $this->generateReport();

        if (!empty($this->options['baseline'])) {
            $diffReport = $this->diffWithBaseline($report, $this->options['baseline']);
            $this->outputReport($diffReport);
            if ($this->scanErrorsCount > 0) {
                return 2;
            }
            if ($this->options['strict'] && $diffReport['summary']['new_violations_count'] > 0) {
                return 1;
            }
            return 0;
        }

        $this->outputReport($report);

        if ($this->scanErrorsCount > 0) {
            return 2;
        }

        if ($this->options['strict'] && $report['summary']['violations_count'] > 0) {
            return 1;
        }

        return 0;
    }

    private function outputReport(array $report): void
    {
        switch ($this->options['format']) {
            case 'json':
                echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
                break;
            case 'markdown':
                echo $this->renderMarkdownReport($report) . PHP_EOL;
                break;
            case 'csv':
                echo $this->renderCsvReport($report) . PHP_EOL;
                break;
            case 'sarif':
                echo $this->renderSarifReport($report) . PHP_EOL;
                break;
            default:
                echo $this->renderTextReport($report) . PHP_EOL;
                break;
        }
    }

    private function scanDirectory(string $dir): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $pathname = str_replace('\\', '/', $file->getPathname());
            $relPath = substr($pathname, strlen($this->rootDir) + 1);

            if ($this->isExcluded($relPath)) {
                continue;
            }

            $basename = $file->getBasename();
            $ext = strtolower($file->getExtension());
            if ($basename === 'Dockerfile' || str_starts_with($basename, '.env')) {
                $ext = $basename === 'Dockerfile' ? 'dockerfile' : 'env';
            }

            if (!isset(self::EXTENSION_MAP[$ext]) && $ext !== 'dockerfile' && $ext !== 'env') {
                continue;
            }

            $this->scanFile($pathname);
        }
    }

    private function isExcluded(string $relPath): bool
    {
        foreach (self::EXCLUDED_DIRS as $excludedDir) {
            if (str_starts_with($relPath, $excludedDir . '/') || $relPath === $excludedDir) {
                return true;
            }
        }

        foreach (self::EXCLUDED_FILES as $excludedFile) {
            if ($relPath === $excludedFile) {
                return true;
            }
        }

        return false;
    }

    private function getScope(string $relPath): string
    {
        if (str_starts_with($relPath, 'tests/')) {
            return 'tests';
        }
        if (str_starts_with($relPath, 'docs/')) {
            return 'docs';
        }
        if (str_starts_with($relPath, 'database/migrations/')) {
            return 'migrations';
        }
        return 'runtime';
    }

    private function scanFile(string $filePath): void
    {
        $relPath = substr(str_replace('\\', '/', $filePath), strlen($this->rootDir) + 1);
        $fileScope = $this->getScope($relPath);

        if ($this->options['scope'] !== 'all') {
            if ($this->options['scope'] === 'runtime' && $fileScope !== 'runtime') {
                return;
            }
            if ($this->options['scope'] === 'tests' && $fileScope !== 'tests') {
                return;
            }
            if ($this->options['scope'] === 'docs' && $fileScope !== 'docs') {
                return;
            }
            if ($this->options['scope'] === 'migrations' && $fileScope !== 'migrations') {
                return;
            }
        }

        $this->inspectedFilesCount++;

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $basename = basename($filePath);
        if ($basename === 'Dockerfile') {
            $ext = 'dockerfile';
        } elseif (str_starts_with($basename, '.env')) {
            $ext = 'env';
        }

        try {
            $content = (string)file_get_contents($filePath);

            switch ($ext) {
                case 'php':
                    $this->scanPhpFile($relPath, $content, $fileScope);
                    break;
                case 'js':
                case 'mjs':
                case 'cjs':
                case 'ts':
                    $this->scanJsFile($relPath, $content, $fileScope, $ext);
                    break;
                case 'html':
                case 'htm':
                case 'twig':
                    $this->scanHtmlFile($relPath, $content, $fileScope, $ext);
                    break;
                case 'json':
                    $this->scanJsonFile($relPath, $content, $fileScope);
                    break;
                case 'yaml':
                case 'yml':
                    $this->scanYamlFile($relPath, $content, $fileScope);
                    break;
                case 'xml':
                    $this->scanXmlFile($relPath, $content, $fileScope);
                    break;
                case 'sh':
                case 'bash':
                    $this->scanShellFile($relPath, $content, $fileScope);
                    break;
                case 'sql':
                    $this->scanSqlFile($relPath, $content, $fileScope);
                    break;
                case 'env':
                    $this->scanEnvFile($relPath, $content, $fileScope);
                    break;
                case 'dockerfile':
                    $this->scanDockerFile($relPath, $content, $fileScope);
                    break;
            }
        } catch (Throwable $e) {
            $this->scanErrorsCount++;
            $finding = $this->createFinding([
                'file' => $relPath,
                'start_line' => 1,
                'start_column' => 1,
                'end_line' => 1,
                'end_column' => 1,
                'literal' => $e->getMessage(),
                'quote_type' => 'error',
                'source_language' => $ext,
                'context' => 'scan_error',
                'scope' => $fileScope,
                'category' => self::CAT_SCAN_ERROR,
                'policy_status' => self::STATUS_VIOLATION,
                'severity' => self::SEV_CRITICAL,
                'owner_layer' => 'system',
                'proposed_target' => self::TARGET_NONE,
                'rationale' => 'File scanning or parsing error occurred: ' . $e->getMessage(),
            ]);
            $this->recordFinding($finding, '', 0);
        }
    }

    private function calculateColumn(string $content, int $offset): int
    {
        $lastNewline = strrpos(substr($content, 0, $offset), "\n");
        if ($lastNewline === false) {
            return $offset + 1;
        }
        return $offset - $lastNewline;
    }

    private function scanPhpFile(string $relPath, string $content, string $scope): void
    {
        $isTest = $scope === 'tests';
        $isRouteDefinition = str_starts_with($relPath, 'routes/') || str_contains($relPath, '/Routes/') || str_contains($relPath, 'RouteContribution') || str_contains($relPath, 'Core/Routing/') || str_contains($relPath, 'OpenApi') || str_contains($relPath, 'GenerateApiDocs') || str_ends_with($relPath, 'Plugin.php');
        $isUniversalCatalog = str_starts_with($relPath, 'resources/i18n/universal/');
        $isLangCatalog = str_starts_with($relPath, 'lang/') || str_contains($relPath, '/lang/') || str_contains($relPath, '/Resources/lang/');
        $isMigration = str_starts_with($relPath, 'database/migrations/');

        $tokens = token_get_all($content);
        $tokenCount = count($tokens);
        $currentOffset = 0;

        for ($i = 0; $i < $tokenCount; $i++) {
            $token = $tokens[$i];

            if (is_string($token)) {
                $currentOffset += strlen($token);
                continue;
            }

            [$id, $text, $line] = $token;
            $tokenLen = strlen($text);
            $startCol = $this->calculateColumn($content, $currentOffset);
            $endLine = $line + substr_count($text, "\n");
            $endCol = $this->calculateColumn($content, $currentOffset + $tokenLen);

            if ($id === T_CONSTANT_ENCAPSED_STRING) {
                $quoteType = str_starts_with($text, "'") ? 'single' : 'double';
                $literal = stripslashes(substr($text, 1, -1));
                $prevToken = $this->getPrevSignificantToken($tokens, $i);
                $context = $this->determinePhpContext($tokens, $i);

                $finding = $this->classifyPhpLiteral(
                    $literal,
                    $relPath,
                    $line,
                    $startCol,
                    $endLine,
                    $endCol,
                    $quoteType,
                    $prevToken,
                    $context,
                    $scope,
                    $isRouteDefinition,
                    $isUniversalCatalog,
                    $isLangCatalog,
                    $isMigration
                );

                $this->recordFinding($finding, $content, $currentOffset);
            } elseif ($id === T_INLINE_HTML) {
                $this->scanInlineHtml($relPath, $text, $line, $startCol, $scope, $content, $currentOffset);
            } elseif ($id === T_START_HEREDOC) {
                $heredocContent = '';
                $j = $i + 1;
                while ($j < $tokenCount && (is_array($tokens[$j]) ? $tokens[$j][0] !== T_END_HEREDOC : true)) {
                    $heredocContent .= is_array($tokens[$j]) ? $tokens[$j][1] : $tokens[$j];
                    $j++;
                }
                $literal = trim($heredocContent);
                if ($literal !== '') {
                    $finding = $this->createFinding([
                        'file' => $relPath,
                        'start_line' => $line,
                        'start_column' => $startCol,
                        'end_line' => $endLine,
                        'end_column' => $endCol,
                        'literal' => $literal,
                        'quote_type' => 'heredoc',
                        'source_language' => 'php',
                        'context' => 'heredoc_block',
                        'scope' => $scope,
                        'category' => self::CAT_LOCALIZABLE_TEXT,
                        'policy_status' => $isTest ? self::STATUS_COMPLIANT : self::STATUS_REVIEW_REQUIRED,
                        'severity' => self::SEV_LOW,
                        'owner_layer' => 'domain',
                        'proposed_target' => self::TARGET_TRANSLATION_KEY,
                    ]);
                    $this->recordFinding($finding, $content, $currentOffset);
                }
            } elseif ($this->options['include_comments'] && ($id === T_COMMENT || $id === T_DOC_COMMENT)) {
                $finding = $this->createFinding([
                    'file' => $relPath,
                    'start_line' => $line,
                    'start_column' => $startCol,
                    'end_line' => $endLine,
                    'end_column' => $endCol,
                    'literal' => trim($text),
                    'quote_type' => 'comment',
                    'source_language' => 'php',
                    'context' => 'code_comment',
                    'scope' => $scope,
                    'category' => self::CAT_LOCALIZABLE_TEXT,
                    'policy_status' => self::STATUS_COMPLIANT,
                    'severity' => self::SEV_INFO,
                    'owner_layer' => 'documentation',
                    'proposed_target' => self::TARGET_NONE,
                ]);
                $this->recordFinding($finding, $content, $currentOffset);
            }

            $currentOffset += $tokenLen;
        }
    }

    private function getPrevSignificantToken(array $tokens, int $currentIndex): ?array
    {
        for ($i = $currentIndex - 1; $i >= 0; $i--) {
            if (is_array($tokens[$i])) {
                if (in_array($tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }
                return $tokens[$i];
            }
            if ($tokens[$i] === '(' || $tokens[$i] === '=' || $tokens[$i] === ',' || $tokens[$i] === '>' || $tokens[$i] === '[' || $tokens[$i] === ':') {
                for ($j = $i - 1; $j >= 0; $j--) {
                    if (is_array($tokens[$j]) && !in_array($tokens[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                        return $tokens[$j];
                    }
                }
            }
        }
        return null;
    }

    private function determinePhpContext(array $tokens, int $index): string
    {
        for ($i = $index - 1; $i >= max(0, $index - 10); $i--) {
            if (is_array($tokens[$i])) {
                $id = $tokens[$i][0];
                $txt = $tokens[$i][1];
                if (in_array($id, [T_DOUBLE_ARROW, T_ARRAY], true)) {
                    return 'array_value';
                }
                if ($id === T_THROW) {
                    return 'exception_instantiation';
                }
                if (in_array($txt, ['__', 'trans', 'trans_choice'], true)) {
                    return 'translation_call';
                }
                if (in_array($txt, ['route', 'route_path', 'url', 'endpoint', 'endpoint_resolve', 'endpoint_url'], true)) {
                    return 'route_helper_call';
                }
                if (in_array($txt, ['config', 'env'], true)) {
                    return 'config_helper_call';
                }
                if (in_array($id, [T_IS_IDENTICAL, T_IS_EQUAL, T_IS_NOT_IDENTICAL, T_IS_NOT_EQUAL], true)) {
                    return 'comparison';
                }
                if (in_array($txt, ['hasRole', 'isRole', 'role', 'hasCapability', 'allows', 'can', 'isSuperAdmin'], true)) {
                    return 'authorization_check';
                }
                if (in_array($txt, ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency', 'log', 'error_log'], true)) {
                    return 'logging_call';
                }
            } elseif ($tokens[$i] === '===' || $tokens[$i] === '==' || $tokens[$i] === '!==' || $tokens[$i] === '!=') {
                return 'comparison';
            }
        }
        return 'general_expression';
    }

    private function scanInlineHtml(string $relPath, string $html, int $baseLine, int $baseCol, string $scope, string $fullContent, int $baseOffset): void
    {
        if (trim($html) === '') {
            return;
        }

        $clean = preg_replace('/<\?php[\s\S]*?\?>/i', '', $html);
        $clean = preg_replace('/<\?[\s\S]*?\?>/i', '', $clean);
        $clean = preg_replace('/<script[\s\S]*?<\/script>/i', '', $clean);
        $clean = preg_replace('/<style[\s\S]*?<\/style>/i', '', $clean);

        if (preg_match_all('/>([^<]{2,})</', $clean, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[1] as $match) {
                $text = trim(html_entity_decode((string)$match[0], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $matchOffset = $match[1];
                $line = $baseLine + substr_count(substr($html, 0, $matchOffset), "\n");
                $col = $this->calculateColumn($html, $matchOffset);

                if (preg_match('/^[A-Za-z0-9_]+(\\\\[A-Za-z0-9_]+)+$/', $text)) {
                    continue;
                }

                if ($this->isLocalizableRawText($text)) {
                    $status = ($scope === 'tests') ? self::STATUS_COMPLIANT : self::STATUS_VIOLATION;
                    $finding = $this->createFinding([
                        'file' => $relPath,
                        'start_line' => $line,
                        'start_column' => $col,
                        'end_line' => $line,
                        'end_column' => $col + mb_strlen($text),
                        'literal' => $text,
                        'quote_type' => 'inline_html',
                        'source_language' => 'html',
                        'context' => 'html_text_node',
                        'scope' => $scope,
                        'category' => self::CAT_LOCALIZABLE_TEXT,
                        'policy_status' => $status,
                        'severity' => $status === self::STATUS_VIOLATION ? self::SEV_HIGH : self::SEV_INFO,
                        'owner_layer' => 'view-layer',
                        'proposed_target' => self::TARGET_TRANSLATION_KEY,
                    ]);
                    $this->recordFinding($finding, $fullContent, $baseOffset + $matchOffset);
                }
            }
        }

        if (preg_match_all('/\b(aria-label|aria-description|alt|title|placeholder|data-confirm|data-swal-title|data-swal-text)\s*=\s*(["\'])(.*?)\2/isu', $clean, $attrMatches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($attrMatches as $am) {
                $attrName = strtolower($am[1][0]);
                $attrVal = trim(html_entity_decode((string)$am[3][0], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $matchOffset = $am[0][1];
                $line = $baseLine + substr_count(substr($html, 0, $matchOffset), "\n");
                $col = $this->calculateColumn($html, $matchOffset);

                if ($this->isLocalizableRawText($attrVal)) {
                    $status = ($scope === 'tests') ? self::STATUS_COMPLIANT : self::STATUS_VIOLATION;
                    $category = str_starts_with($attrName, 'aria-') || $attrName === 'alt' || $attrName === 'title' || $attrName === 'placeholder'
                        ? self::CAT_ACCESSIBILITY_TEXT
                        : self::CAT_LOCALIZABLE_TEXT;

                    $finding = $this->createFinding([
                        'file' => $relPath,
                        'start_line' => $line,
                        'start_column' => $col,
                        'end_line' => $line,
                        'end_column' => $col + mb_strlen($attrVal),
                        'literal' => $attrVal,
                        'quote_type' => $am[2][0] === "'" ? 'single' : 'double',
                        'source_language' => 'html',
                        'context' => "html_attribute_{$attrName}",
                        'scope' => $scope,
                        'category' => $category,
                        'policy_status' => $status,
                        'severity' => $status === self::STATUS_VIOLATION ? self::SEV_HIGH : self::SEV_INFO,
                        'owner_layer' => 'view-layer',
                        'proposed_target' => self::TARGET_TRANSLATION_KEY,
                    ]);
                    $this->recordFinding($finding, $fullContent, $baseOffset + $matchOffset);
                }
            }
        }
    }

    private function scanJsFile(string $relPath, string $content, string $scope, string $ext): void
    {
        $isTest = $scope === 'tests';
        $isPublicDist = str_starts_with($relPath, 'public/');

        if (preg_match_all('/([\'"`])((?:\\\\\1|(?!\1).)*)\1/u', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $match) {
                $quoteChar = $match[1][0];
                $literal = $match[2][0];
                $offset = $match[0][1];
                $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                $col = $this->calculateColumn($content, $offset);
                $endLine = $line + substr_count($literal, "\n");
                $endCol = $this->calculateColumn($content, $offset + strlen($match[0][0]));
                $quoteType = $quoteChar === "'" ? 'single' : ($quoteChar === '"' ? 'double' : 'backtick');

                $lines = explode("\n", $content);
                $lineContent = $lines[$line - 1] ?? '';
                $context = 'js_expression';

                if (str_contains($lineContent, 'fetch(') || str_contains($lineContent, 'axios.') || str_contains($lineContent, 'http.')) {
                    $context = 'http_request';
                } elseif (preg_match('/(?:hasRole|isRole|user\.role|currentUser\.role|auth\.role|userRole|role\s*===|role\s*==|roles\.includes)\b/i', $lineContent)) {
                    $context = 'authorization_check';
                }

                $finding = $this->classifyJsLiteral(
                    $literal,
                    $relPath,
                    $line,
                    $col,
                    $endLine,
                    $endCol,
                    $quoteType,
                    $context,
                    $scope,
                    $isTest,
                    $isPublicDist,
                    $ext
                );

                $this->recordFinding($finding, $content, $offset);
            }
        }
    }

    private function scanHtmlFile(string $relPath, string $content, string $scope, string $ext): void
    {
        $this->scanInlineHtml($relPath, $content, 1, 1, $scope, $content, 0);
    }

    private function scanJsonFile(string $relPath, string $content, string $scope): void
    {
        $isUniversal = str_starts_with($relPath, 'resources/i18n/universal/');
        $isManifest = str_ends_with($relPath, 'manifest.json');

        if ($isUniversal || $isManifest) {
            return;
        }

        $decoded = json_decode($content, true);
        if (!is_array($decoded)) {
            return;
        }

        $this->inspectJsonArray($relPath, $decoded, 1, $scope, $content);
    }

    private function inspectJsonArray(string $relPath, array $data, int $line, string $scope, string $content): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $this->inspectJsonArray($relPath, $value, $line, $scope, $content);
            } elseif (is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed === '') {
                    continue;
                }

                $category = self::CAT_RUNTIME_SETTING;
                $status = self::STATUS_COMPLIANT;
                $target = self::TARGET_CONFIG;

                if (str_starts_with($trimmed, '/api/')) {
                    $category = self::CAT_INTERNAL_ROUTE;
                    $status = ($scope === 'tests') ? self::STATUS_COMPLIANT : self::STATUS_REVIEW_REQUIRED;
                    $target = self::TARGET_NAMED_ROUTE;
                } elseif (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
                    $category = self::CAT_EXTERNAL_SERVICE_ENDPOINT;
                    $status = self::STATUS_COMPLIANT;
                    $target = self::TARGET_UNIVERSAL_CATALOG;
                }

                $finding = $this->createFinding([
                    'file' => $relPath,
                    'start_line' => $line,
                    'start_column' => 1,
                    'end_line' => $line,
                    'end_column' => 1,
                    'literal' => $trimmed,
                    'quote_type' => 'json_value',
                    'source_language' => 'json',
                    'context' => "json_key_{$key}",
                    'scope' => $scope,
                    'category' => $category,
                    'policy_status' => $status,
                    'severity' => self::SEV_INFO,
                    'owner_layer' => 'devops',
                    'proposed_target' => $target,
                ]);
                $this->recordFinding($finding, $content, 0);
            }
        }
    }

    private function scanYamlFile(string $relPath, string $content, string $scope): void
    {
        if (preg_match_all('/:\s*["\']([^"\']{2,})["\']/m', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $match) {
                $literal = $match[1][0];
                $offset = $match[0][1];
                $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                $col = $this->calculateColumn($content, $offset);

                $category = self::CAT_RUNTIME_SETTING;
                $status = self::STATUS_COMPLIANT;
                $target = self::TARGET_CONFIG;

                if (str_starts_with($literal, '/api/')) {
                    $category = self::CAT_INTERNAL_ROUTE;
                    $status = ($scope === 'tests') ? self::STATUS_COMPLIANT : self::STATUS_REVIEW_REQUIRED;
                    $target = self::TARGET_NAMED_ROUTE;
                } elseif (str_starts_with($literal, 'http://') || str_starts_with($literal, 'https://')) {
                    $category = self::CAT_EXTERNAL_SERVICE_ENDPOINT;
                    $status = self::STATUS_COMPLIANT;
                    $target = self::TARGET_UNIVERSAL_CATALOG;
                }

                $finding = $this->createFinding([
                    'file' => $relPath,
                    'start_line' => $line,
                    'start_column' => $col,
                    'end_line' => $line,
                    'end_column' => $col + strlen($literal),
                    'literal' => $literal,
                    'quote_type' => 'yaml_value',
                    'source_language' => 'yaml',
                    'context' => 'yaml_property',
                    'scope' => $scope,
                    'category' => $category,
                    'policy_status' => $status,
                    'severity' => self::SEV_INFO,
                    'owner_layer' => 'devops',
                    'proposed_target' => $target,
                ]);
                $this->recordFinding($finding, $content, $offset);
            }
        }
    }

    private function scanXmlFile(string $relPath, string $content, string $scope): void
    {
        if (preg_match_all('/>([^<]{2,})</', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $match) {
                $literal = trim($match[1][0]);
                if ($literal === '') {
                    continue;
                }
                $offset = $match[0][1];
                $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                $col = $this->calculateColumn($content, $offset);

                $finding = $this->createFinding([
                    'file' => $relPath,
                    'start_line' => $line,
                    'start_column' => $col,
                    'end_line' => $line,
                    'end_column' => $col + strlen($literal),
                    'literal' => $literal,
                    'quote_type' => 'xml_node',
                    'source_language' => 'xml',
                    'context' => 'xml_text_node',
                    'scope' => $scope,
                    'category' => self::CAT_RUNTIME_SETTING,
                    'policy_status' => self::STATUS_COMPLIANT,
                    'severity' => self::SEV_INFO,
                    'owner_layer' => 'devops',
                    'proposed_target' => self::TARGET_NONE,
                ]);
                $this->recordFinding($finding, $content, $offset);
            }
        }
    }

    private function scanShellFile(string $relPath, string $content, string $scope): void
    {
        if (preg_match_all('/(?:echo|printf)\s+["\']([^"\']{3,})["\']/', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $match) {
                $literal = $match[1][0];
                $offset = $match[0][1];
                $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                $col = $this->calculateColumn($content, $offset);

                $finding = $this->createFinding([
                    'file' => $relPath,
                    'start_line' => $line,
                    'start_column' => $col,
                    'end_line' => $line,
                    'end_column' => $col + strlen($literal),
                    'literal' => $literal,
                    'quote_type' => 'double',
                    'source_language' => 'shell',
                    'context' => 'shell_echo',
                    'scope' => $scope,
                    'category' => self::CAT_CLI_TEXT,
                    'policy_status' => self::STATUS_COMPLIANT,
                    'severity' => self::SEV_INFO,
                    'owner_layer' => 'devops',
                    'proposed_target' => self::TARGET_NONE,
                ]);
                $this->recordFinding($finding, $content, $offset);
            }
        }
    }

    private function scanSqlFile(string $relPath, string $content, string $scope): void
    {
        if (preg_match_all('/\'([^\']{2,})\'/', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $match) {
                $literal = $match[1][0];
                $offset = $match[0][1];
                $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                $col = $this->calculateColumn($content, $offset);

                $finding = $this->createFinding([
                    'file' => $relPath,
                    'start_line' => $line,
                    'start_column' => $col,
                    'end_line' => $line,
                    'end_column' => $col + strlen($literal),
                    'literal' => $literal,
                    'quote_type' => 'single',
                    'source_language' => 'sql',
                    'context' => 'sql_literal',
                    'scope' => $scope,
                    'category' => self::CAT_DATABASE_IDENTIFIER,
                    'policy_status' => self::STATUS_COMPLIANT,
                    'severity' => self::SEV_INFO,
                    'owner_layer' => 'database',
                    'proposed_target' => self::TARGET_NONE,
                ]);
                $this->recordFinding($finding, $content, $offset);
            }
        }
    }

    private function scanEnvFile(string $relPath, string $content, string $scope): void
    {
        $lines = explode("\n", $content);
        foreach ($lines as $lineNum => $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            if (str_contains($trimmed, '=')) {
                [$key, $val] = explode('=', $trimmed, 2);
                $key = trim($key);
                $val = trim($val, " \t\n\r\0\x0B\"'");

                $isSecret = $this->isLikelySecret($key, $val);
                $cat = $isSecret ? self::CAT_CREDENTIAL_OR_SECRET : self::CAT_RUNTIME_SETTING;
                $isLocalEnv = ($relPath === '.env' || $relPath === '.env.local' || $relPath === '.env.example');
                $status = ($isSecret && $scope !== 'tests' && !$isLocalEnv) ? self::STATUS_VIOLATION : self::STATUS_COMPLIANT;

                $finding = $this->createFinding([
                    'file' => $relPath,
                    'start_line' => $lineNum + 1,
                    'start_column' => 1,
                    'end_line' => $lineNum + 1,
                    'end_column' => strlen($line),
                    'literal' => $val,
                    'quote_type' => 'env_value',
                    'source_language' => 'env',
                    'context' => "env_key_{$key}",
                    'scope' => $scope,
                    'category' => $cat,
                    'policy_status' => $status,
                    'severity' => $status === self::STATUS_VIOLATION ? self::SEV_CRITICAL : self::SEV_INFO,
                    'owner_layer' => 'devops',
                    'proposed_target' => $isSecret ? self::TARGET_SECRET_STORE : self::TARGET_CONFIG,
                ]);
                $this->recordFinding($finding, $content, 0);
            }
        }
    }

    private function scanDockerFile(string $relPath, string $content, string $scope): void
    {
        $lines = explode("\n", $content);
        foreach ($lines as $lineNum => $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            if (preg_match('/^(?:ENV|ARG|LABEL)\s+([A-Za-z0-9_]+)\s*=\s*["\']?(.*?)["\']?$/', $trimmed, $m)) {
                $key = $m[1];
                $val = $m[2];
                $isSecret = $this->isLikelySecret($key, $val);

                $finding = $this->createFinding([
                    'file' => $relPath,
                    'start_line' => $lineNum + 1,
                    'start_column' => 1,
                    'end_line' => $lineNum + 1,
                    'end_column' => strlen($line),
                    'literal' => $val,
                    'quote_type' => 'dockerfile_instruction',
                    'source_language' => 'dockerfile',
                    'context' => "docker_{$key}",
                    'scope' => $scope,
                    'category' => $isSecret ? self::CAT_CREDENTIAL_OR_SECRET : self::CAT_RUNTIME_SETTING,
                    'policy_status' => ($isSecret && $val !== '') ? self::STATUS_VIOLATION : self::STATUS_COMPLIANT,
                    'severity' => ($isSecret && $val !== '') ? self::SEV_CRITICAL : self::SEV_INFO,
                    'owner_layer' => 'devops',
                    'proposed_target' => $isSecret ? self::TARGET_SECRET_STORE : self::TARGET_CONFIG,
                ]);
                $this->recordFinding($finding, $content, 0);
            }
        }
    }

    private function isLikelySecret(string $key, string $val): bool
    {
        $lowerKey = strtolower($key);
        foreach (self::SECRET_KEYWORDS as $kw) {
            if (str_contains($lowerKey, $kw)) {
                return true;
            }
        }

        if (preg_match('/^(?:ghp_|sk_live_|bearer\s+|ey[A-Za-z0-9-_=]+\.[A-Za-z0-9-_=]+\.?)/i', $val)) {
            return true;
        }

        return false;
    }

    private function maskSecret(string $literal): string
    {
        $len = mb_strlen($literal);
        if ($len <= 6) {
            return '******';
        }
        return mb_substr($literal, 0, 3) . str_repeat('*', min(12, $len - 6)) . mb_substr($literal, -3);
    }

    private function classifyPhpLiteral(
        string $literal,
        string $relPath,
        int $startLine,
        int $startCol,
        int $endLine,
        int $endCol,
        string $quoteType,
        ?array $prevToken,
        string $context,
        string $scope,
        bool $isRouteDefinition,
        bool $isUniversalCatalog,
        bool $isLangCatalog,
        bool $isMigration
    ): array {
        $trimmed = trim($literal);
        $prevTokenName = $prevToken[1] ?? '';
        $isTest = $scope === 'tests';

        if (isset($this->allowlist[$literal])) {
            $allow = $this->allowlist[$literal];
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => $allow['category'] ?? self::CAT_PROTOCOL_CONSTANT,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => $allow['owner'] ?? 'allowlist',
                'proposed_target' => self::TARGET_NONE,
                'rationale' => $allow['rationale'] ?? 'Structured allowlisted literal',
            ]);
        }

        if ($isUniversalCatalog) {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_RUNTIME_SETTING,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => 'universal-catalog',
                'proposed_target' => self::TARGET_UNIVERSAL_CATALOG,
                'rationale' => 'Universal catalog item',
            ]);
        }

        if ($isLangCatalog) {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_LOCALIZABLE_TEXT,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => 'i18n',
                'proposed_target' => self::TARGET_TRANSLATION_KEY,
                'rationale' => 'Translation catalog source string',
            ]);
        }

        if ($isMigration) {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_HISTORICAL_MIGRATION,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => 'database',
                'proposed_target' => self::TARGET_NONE,
                'rationale' => 'Migration schema definition string',
            ]);
        }

        if ($isTest) {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_TEST_FIXTURE,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => 'testing',
                'proposed_target' => self::TARGET_NONE,
                'rationale' => 'Test fixture string',
            ]);
        }

        if (in_array($literal, self::HTTP_METHODS, true) || in_array($literal, self::MIME_TYPES, true) || preg_match('/^(?:text|application|image|multipart|audio|video)\/[a-z0-9\-\.\+]+(?:\s*;\s*charset=[a-z0-9\-]+)?$/i', $literal)) {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_PROTOCOL_CONSTANT,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => 'http',
                'proposed_target' => self::TARGET_BACKED_ENUM,
                'rationale' => 'Standard protocol constant',
            ]);
        }

        if ($literal === '/api/' || $literal === '/api' || $literal === '/auth/' || $literal === '/admin/' || $literal === '/') {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_PROTOCOL_CONSTANT,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => 'routing',
                'proposed_target' => self::TARGET_NONE,
                'rationale' => 'Route path prefix constant',
            ]);
        }

        if (in_array(strtolower($trimmed), self::FORBIDDEN_ROLE_PATTERNS, true)) {
            $isDirectCheck = ($context === 'authorization_check' || $context === 'comparison' || in_array($prevTokenName, ['hasRole', 'isRole', 'role', 'hasCapability', 'allows', 'can', 'isSuperAdmin'], true));
            $policyStatus = $isDirectCheck ? self::STATUS_VIOLATION : self::STATUS_REVIEW_REQUIRED;
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_ROLE_NAME_DEPENDENCY,
                'policy_status' => $policyStatus,
                'severity' => $policyStatus === self::STATUS_VIOLATION ? self::SEV_HIGH : self::SEV_MEDIUM,
                'owner_layer' => 'identity-access',
                'proposed_target' => self::TARGET_DATABASE_RECORD,
                'rationale' => $isDirectCheck ? 'Hardcoded role string in authorization check (use capability)' : 'Role token reference',
            ]);
        }

        if (in_array($prevTokenName, ['__', 'trans', 'trans_choice'], true)) {
            $exists = isset($this->translationKeys[$literal]);
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => 'translation_call',
                'scope' => $scope,
                'category' => self::CAT_LOCALIZABLE_TEXT,
                'policy_status' => $exists ? self::STATUS_COMPLIANT : self::STATUS_REVIEW_REQUIRED,
                'severity' => $exists ? self::SEV_INFO : self::SEV_MEDIUM,
                'owner_layer' => 'i18n',
                'proposed_target' => self::TARGET_TRANSLATION_KEY,
                'catalog_key' => $literal,
                'catalog_key_exists' => $exists,
                'rationale' => $exists ? 'Registered translation key' : 'Translation key referenced but missing from catalog',
            ]);
        }

        if (in_array($prevTokenName, ['route', 'route_path', 'url', 'endpoint', 'endpoint_resolve', 'endpoint_url'], true)) {
            $exists = isset($this->namedRoutes[$literal]) || isset($this->universalEndpoints[$literal]);
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => 'route_helper_call',
                'scope' => $scope,
                'category' => self::CAT_INTERNAL_ROUTE,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => 'routing',
                'proposed_target' => self::TARGET_NAMED_ROUTE,
                'catalog_key' => $literal,
                'catalog_key_exists' => $exists,
                'rationale' => 'Named route reference',
            ]);
        }

        if (str_starts_with($trimmed, '/api/') || str_starts_with($trimmed, '/admin/') || str_starts_with($trimmed, '/auth/')) {
            $isAllowedInRouteReg = $isRouteDefinition || str_contains($relPath, 'Middleware');
            $status = $isAllowedInRouteReg ? self::STATUS_COMPLIANT : self::STATUS_VIOLATION;
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_INTERNAL_ROUTE,
                'policy_status' => $status,
                'severity' => $status === self::STATUS_VIOLATION ? self::SEV_HIGH : self::SEV_INFO,
                'owner_layer' => 'routing',
                'proposed_target' => self::TARGET_NAMED_ROUTE,
                'rationale' => $status === self::STATUS_VIOLATION ? 'Hardcoded internal route path (use RouteCatalog/named route)' : 'Route definition or middleware constant',
            ]);
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            $isResolver = str_contains($relPath, 'ServiceEndpointResolver') || str_contains($relPath, 'services.php');
            $status = $isResolver ? self::STATUS_COMPLIANT : self::STATUS_REVIEW_REQUIRED;
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_EXTERNAL_SERVICE_ENDPOINT,
                'policy_status' => $status,
                'severity' => $status === self::STATUS_REVIEW_REQUIRED ? self::SEV_MEDIUM : self::SEV_INFO,
                'owner_layer' => 'infrastructure',
                'proposed_target' => self::TARGET_UNIVERSAL_CATALOG,
                'rationale' => 'External URL endpoint',
            ]);
        }

        if ($context === 'logging_call') {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => 'logging_call',
                'scope' => $scope,
                'category' => self::CAT_STRUCTURED_LOG_EVENT,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => 'infrastructure',
                'proposed_target' => self::TARGET_TRANSLATION_KEY,
                'rationale' => 'Log output string',
            ]);
        }

        if ($context === 'exception_instantiation') {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => 'exception_instantiation',
                'scope' => $scope,
                'category' => self::CAT_API_USER_MESSAGE,
                'policy_status' => self::STATUS_REVIEW_REQUIRED,
                'severity' => self::SEV_LOW,
                'owner_layer' => 'domain',
                'proposed_target' => self::TARGET_TRANSLATION_KEY,
                'rationale' => 'Exception error message string',
            ]);
        }

        if ($this->isLocalizableRawText($trimmed) && !$isRouteDefinition) {
            $isView = str_contains($relPath, '/views/') || str_contains($relPath, 'themes/') || str_contains($relPath, 'Presenter');
            $status = $isView ? self::STATUS_VIOLATION : self::STATUS_REVIEW_REQUIRED;
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => 'php',
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_LOCALIZABLE_TEXT,
                'policy_status' => $status,
                'severity' => $status === self::STATUS_VIOLATION ? self::SEV_HIGH : self::SEV_MEDIUM,
                'owner_layer' => $isView ? 'view-layer' : 'application',
                'proposed_target' => self::TARGET_TRANSLATION_KEY,
                'rationale' => $isView ? 'Unlocalized natural language text in view/presenter' : 'Potential user-visible natural language text',
            ]);
        }

        return $this->createFinding([
            'file' => $relPath,
            'start_line' => $startLine,
            'start_column' => $startCol,
            'end_line' => $endLine,
            'end_column' => $endCol,
            'literal' => $literal,
            'quote_type' => $quoteType,
            'source_language' => 'php',
            'context' => $context,
            'scope' => $scope,
            'category' => self::CAT_PROTOCOL_CONSTANT,
            'policy_status' => self::STATUS_COMPLIANT,
            'severity' => self::SEV_INFO,
            'owner_layer' => 'framework',
            'proposed_target' => self::TARGET_NONE,
            'rationale' => 'Internal technical token / identifier',
        ]);
    }

    private function classifyJsLiteral(
        string $literal,
        string $relPath,
        int $startLine,
        int $startCol,
        int $endLine,
        int $endCol,
        string $quoteType,
        string $context,
        string $scope,
        bool $isTest,
        bool $isPublicDist,
        string $ext
    ): array {
        $trimmed = trim($literal);

        if ($isTest) {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => $ext,
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_TEST_FIXTURE,
                'policy_status' => self::STATUS_COMPLIANT,
                'severity' => self::SEV_INFO,
                'owner_layer' => 'testing',
                'proposed_target' => self::TARGET_NONE,
                'rationale' => 'JavaScript test fixture',
            ]);
        }

        if (str_starts_with($trimmed, '/api/')) {
            $status = ($isPublicDist || $literal === '/api/') ? self::STATUS_COMPLIANT : self::STATUS_VIOLATION;
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => $ext,
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_INTERNAL_ROUTE,
                'policy_status' => $status,
                'severity' => $status === self::STATUS_VIOLATION ? self::SEV_HIGH : self::SEV_INFO,
                'owner_layer' => 'view-layer',
                'proposed_target' => self::TARGET_NAMED_ROUTE,
                'rationale' => $status === self::STATUS_VIOLATION ? 'Hardcoded API path in frontend JS (use endpoint(name, params))' : 'Compiled dist asset or prefix token',
            ]);
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => $ext,
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_EXTERNAL_SERVICE_ENDPOINT,
                'policy_status' => self::STATUS_REVIEW_REQUIRED,
                'severity' => self::SEV_MEDIUM,
                'owner_layer' => 'view-layer',
                'proposed_target' => self::TARGET_UNIVERSAL_CATALOG,
                'rationale' => 'External endpoint URL in JavaScript',
            ]);
        }

        if (in_array(strtolower($trimmed), self::FORBIDDEN_ROLE_PATTERNS, true) && !$isPublicDist) {
            $isAuth = ($context === 'authorization_check');
            $status = $isAuth ? self::STATUS_VIOLATION : self::STATUS_COMPLIANT;
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => $ext,
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_ROLE_NAME_DEPENDENCY,
                'policy_status' => $status,
                'severity' => $status === self::STATUS_VIOLATION ? self::SEV_HIGH : self::SEV_INFO,
                'owner_layer' => 'view-layer',
                'proposed_target' => self::TARGET_DATABASE_RECORD,
                'rationale' => $status === self::STATUS_VIOLATION ? 'Hardcoded role check in JavaScript (use permission/capability)' : 'Role token constant',
            ]);
        }

        if ($this->isLocalizableRawText($trimmed) && !$isPublicDist) {
            return $this->createFinding([
                'file' => $relPath,
                'start_line' => $startLine,
                'start_column' => $startCol,
                'end_line' => $endLine,
                'end_column' => $endCol,
                'literal' => $literal,
                'quote_type' => $quoteType,
                'source_language' => $ext,
                'context' => $context,
                'scope' => $scope,
                'category' => self::CAT_LOCALIZABLE_TEXT,
                'policy_status' => self::STATUS_REVIEW_REQUIRED,
                'severity' => self::SEV_MEDIUM,
                'owner_layer' => 'view-layer',
                'proposed_target' => self::TARGET_TRANSLATION_KEY,
                'rationale' => 'Potential hardcoded text in JavaScript',
            ]);
        }

        return $this->createFinding([
            'file' => $relPath,
            'start_line' => $startLine,
            'start_column' => $startCol,
            'end_line' => $endLine,
            'end_column' => $endCol,
            'literal' => $literal,
            'quote_type' => $quoteType,
            'source_language' => $ext,
            'context' => $context,
            'scope' => $scope,
            'category' => self::CAT_PROTOCOL_CONSTANT,
            'policy_status' => self::STATUS_COMPLIANT,
            'severity' => self::SEV_INFO,
            'owner_layer' => 'view-layer',
            'proposed_target' => self::TARGET_NONE,
            'rationale' => 'JavaScript identifier / DOM selector',
        ]);
    }

    private function createFinding(array $params): array
    {
        $rawLiteral = (string)($params['literal'] ?? '');
        $isSecret = ($params['category'] ?? '') === self::CAT_CREDENTIAL_OR_SECRET;
        $displayLiteral = $isSecret ? $this->maskSecret($rawLiteral) : $rawLiteral;
        $file = (string)($params['file'] ?? '');
        $context = (string)($params['context'] ?? '');

        $literalHash = hash('sha256', trim($rawLiteral));

        $mapKey = "{$file}:{$context}:{$literalHash}";
        $this->fingerprintOccurrenceMap[$mapKey] = ($this->fingerprintOccurrenceMap[$mapKey] ?? 0) + 1;
        $occurrenceIndex = $this->fingerprintOccurrenceMap[$mapKey];

        $fingerprint = sha1(sprintf(
            '%s:%s:%s:%d',
            $file,
            $context,
            $literalHash,
            $occurrenceIndex
        ));

        return [
            'file' => $file,
            'start_line' => (int)($params['start_line'] ?? 1),
            'start_column' => (int)($params['start_column'] ?? 1),
            'end_line' => (int)($params['end_line'] ?? 1),
            'end_column' => (int)($params['end_column'] ?? 1),
            'literal' => $displayLiteral,
            'quote_type' => $params['quote_type'] ?? 'single',
            'source_language' => $params['source_language'] ?? 'php',
            'context' => $context,
            'scope' => $params['scope'] ?? 'runtime',
            'category' => $params['category'] ?? self::CAT_PROTOCOL_CONSTANT,
            'policy_status' => $params['policy_status'] ?? self::STATUS_COMPLIANT,
            'severity' => $params['severity'] ?? self::SEV_INFO,
            'owner_layer' => $params['owner_layer'] ?? 'framework',
            'proposed_target' => $params['proposed_target'] ?? self::TARGET_NONE,
            'fingerprint' => $fingerprint,
            'literal_hash' => $literalHash,
            'catalog_key' => $params['catalog_key'] ?? null,
            'catalog_key_exists' => $params['catalog_key_exists'] ?? null,
            'rationale' => $params['rationale'] ?? '',
        ];
    }

    private function recordFinding(array $finding, string $content, int $offset): void
    {
        if ($this->options['category'] !== '' && $finding['category'] !== $this->options['category']) {
            return;
        }

        if ($this->options['severity'] !== '' && $finding['severity'] !== $this->options['severity']) {
            return;
        }

        if ($this->options['status'] !== '' && $finding['policy_status'] !== $this->options['status']) {
            return;
        }

        if ($this->options['owner'] !== '' && $finding['owner_layer'] !== $this->options['owner']) {
            return;
        }

        if ($this->options['violations'] && $finding['policy_status'] !== self::STATUS_VIOLATION) {
            return;
        }

        if ($this->options['context'] && $offset >= 0 && strlen($content) > 0) {
            $finding['snippet'] = $this->extractSnippet($content, $finding['start_line']);
        }

        $this->findings[] = $finding;
        $this->rawInventory[] = $finding;
    }

    private function extractSnippet(string $content, int $targetLine): string
    {
        $lines = explode("\n", $content);
        $start = max(0, $targetLine - 2);
        $end = min(count($lines) - 1, $targetLine + 1);
        $snippet = [];
        for ($l = $start; $l <= $end; $l++) {
            $prefix = ($l + 1 === $targetLine) ? '> ' : '  ';
            $snippet[] = sprintf('%s%4d | %s', $prefix, $l + 1, $lines[$l]);
        }
        return implode("\n", $snippet);
    }

    private function isLocalizableRawText(string $text): bool
    {
        $trimmed = trim($text);
        if (mb_strlen($trimmed) < 3) {
            return false;
        }

        if (preg_match('/^[0-9\s.,:\-_+=\/\\\\()#%&;!?*|><[\]{}@$]+$/', $trimmed)) {
            return false;
        }

        if (preg_match('/^[a-z0-9_\-\.\:\/]+$/i', $trimmed) && !str_contains($trimmed, ' ')) {
            return false;
        }

        if ($this->isTechnicalViewToken($trimmed)) {
            return false;
        }

        return preg_match('/[a-zA-ZğüşıöçĞÜŞİÖÇ]{3,}/u', $trimmed) === 1;
    }

    private function isTechnicalViewToken(string $str): bool
    {
        $trimmed = trim($str);
        if ($trimmed === '') {
            return true;
        }

        if (str_starts_with($trimmed, '?') || str_starts_with($trimmed, ':') || str_starts_with($trimmed, '/') || str_starts_with($trimmed, '#') || str_starts_with($trimmed, '<') || str_ends_with($trimmed, '>') || str_starts_with($trimmed, '&')) {
            return true;
        }

        if (str_contains($trimmed, 'partials/') || str_contains($trimmed, 'components/') || str_ends_with($trimmed, '.php') || str_ends_with($trimmed, '.webp') || str_ends_with($trimmed, '.png') || str_ends_with($trimmed, '.jpg') || str_ends_with($trimmed, '.svg') || str_ends_with($trimmed, '.css') || str_ends_with($trimmed, '.js')) {
            return true;
        }

        if (str_contains($trimmed, 'hx-') || str_contains($trimmed, 'data-') || str_contains($trimmed, 'aria-') || str_contains($trimmed, 'class=') || str_contains($trimmed, 'style=') || str_contains($trimmed, 'title=') || str_contains($trimmed, 'placeholder=')) {
            if (preg_match('/^(?:aria-[a-z0-9-]+|data-[a-z0-9-]+|class|id|name|type|href|rel|target|style|sort|order|status|action|value|pattern|accept|title|placeholder|tabindex|autocomplete|autocapitalize|autocorrect|spellcheck)\s*=\s*["\']?[a-z0-9_\-\.\:\/\[\]%#\s,]*["\']?$/i', $trimmed)) {
                return true;
            }
            if (preg_match('/^(?:aria-[a-z0-9-]+|data-[a-z0-9-]+|title|placeholder)\s*=\s*["\']?["\']?$/i', $trimmed)) {
                return true;
            }
        }

        if (preg_match('/^(?:aria-[a-z0-9-]+|data-[a-z0-9-]+|class|id|name|type|href|rel|target|style|sort|order|status|action|value|pattern|accept|title|placeholder|tabindex)\s*=\s*["\']?[a-z0-9_\-\.\:\/\[\]%#\s,]*["\']?$/i', $trimmed)) {
            return true;
        }

        if (preg_match('/^[a-z0-9_\-\.\:\/\[\]%=&]+$/i', $trimmed) && !str_contains($trimmed, ' ')) {
            return true;
        }

        if (preg_match('/^[a-z0-9]+(,[a-z0-9]+)+$/i', $trimmed)) {
            return true;
        }

        if (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}')) {
            return true;
        }

        if (preg_match('/^(?:true|false|null|undefined|page|dialog|menu|button|search|alert|status|region|main|banner|contentinfo|navigation|complementary)$/i', $trimmed)) {
            return true;
        }

        $tokens = explode(' ', $trimmed);
        if (count($tokens) > 1) {
            $allCss = true;
            foreach ($tokens as $t) {
                if ($t === '') {
                    continue;
                }
                if (!preg_match('/^[a-z0-9_\-:\/\[\]%#\.]+$/i', $t)) {
                    $allCss = false;
                    break;
                }
            }
            if ($allCss) {
                return true;
            }
        }

        return false;
    }

    private function generateReport(): array
    {
        $totalCount = count($this->findings);
        $violationsCount = 0;
        $byCategory = [];
        $byStatus = [];
        $bySeverity = [];
        $byOwnerLayer = [];
        $byProposedTarget = [];
        $byScope = [];
        $violations = [];

        foreach ($this->findings as $finding) {
            $cat = $finding['category'];
            $st = $finding['policy_status'];
            $sev = $finding['severity'];
            $owner = $finding['owner_layer'];
            $target = $finding['proposed_target'];
            $scope = $finding['scope'];

            $byCategory[$cat] = ($byCategory[$cat] ?? 0) + 1;
            $byStatus[$st] = ($byStatus[$st] ?? 0) + 1;
            $bySeverity[$sev] = ($bySeverity[$sev] ?? 0) + 1;
            $byOwnerLayer[$owner] = ($byOwnerLayer[$owner] ?? 0) + 1;
            $byProposedTarget[$target] = ($byProposedTarget[$target] ?? 0) + 1;
            $byScope[$scope] = ($byScope[$scope] ?? 0) + 1;

            if ($st === self::STATUS_VIOLATION) {
                $violationsCount++;
                $violations[] = $finding;
            }
        }

        return [
            'summary' => [
                'total_inspected_files' => $this->inspectedFilesCount,
                'total_literals_found' => $totalCount,
                'violations_count' => $violationsCount,
                'compliant_count' => $byStatus[self::STATUS_COMPLIANT] ?? 0,
                'review_required_count' => $byStatus[self::STATUS_REVIEW_REQUIRED] ?? 0,
                'excluded_count' => $byStatus[self::STATUS_EXCLUDED] ?? 0,
                'scan_errors_count' => $this->scanErrorsCount,
            ],
            'breakdown_by_category' => $byCategory,
            'breakdown_by_status' => $byStatus,
            'breakdown_by_severity' => $bySeverity,
            'breakdown_by_owner_layer' => $byOwnerLayer,
            'breakdown_by_proposed_target' => $byProposedTarget,
            'breakdown_by_scope' => $byScope,
            'violations' => $violations,
            'inventory' => $this->options['raw'] ? $this->rawInventory : [],
        ];
    }

    private function diffWithBaseline(array $currentReport, string $baselineFile): array
    {
        if (!file_exists($baselineFile)) {
            return array_merge($currentReport, [
                'baseline_diff' => ['status' => 'baseline_not_found', 'file' => $baselineFile],
            ]);
        }

        $baselineData = json_decode((string)file_get_contents($baselineFile), true);
        if (!is_array($baselineData)) {
            return array_merge($currentReport, [
                'baseline_diff' => ['status' => 'invalid_baseline_json', 'file' => $baselineFile],
            ]);
        }

        $baselineFingerprints = [];
        foreach ($baselineData['violations'] ?? [] as $v) {
            if (isset($v['fingerprint'])) {
                $baselineFingerprints[$v['fingerprint']] = $v;
            }
        }

        $newViolations = [];
        $resolvedViolations = $baselineFingerprints;

        foreach ($currentReport['violations'] as $v) {
            $fp = $v['fingerprint'];
            if (isset($resolvedViolations[$fp])) {
                unset($resolvedViolations[$fp]);
            } else {
                $newViolations[] = $v;
            }
        }

        $currentReport['summary']['new_violations_count'] = count($newViolations);
        $currentReport['summary']['resolved_violations_count'] = count($resolvedViolations);
        $currentReport['baseline_diff'] = [
            'new_violations' => $newViolations,
            'resolved_violations' => array_values($resolvedViolations),
        ];

        return $currentReport;
    }

    private function renderMarkdownReport(array $report): string
    {
        $s = $report['summary'];
        $out = "# String Literal & Localization Inventory Audit Report\n\n";
        $out .= "| Metric | Value |\n|---|---|\n";
        $out .= "| **Inspected Files** | {$s['total_inspected_files']} |\n";
        $out .= "| **Total Literals (Raw Inventory)** | {$s['total_literals_found']} |\n";
        $out .= "| **Policy Violations** | {$s['violations_count']} |\n";
        $out .= "| **Compliant Literals** | {$s['compliant_count']} |\n";
        $out .= "| **Review Required** | {$s['review_required_count']} |\n";
        $out .= "| **Excluded** | {$s['excluded_count']} |\n";
        $out .= "| **Scan Errors** | {$s['scan_errors_count']} |\n\n";

        $out .= "## Breakdown by Category\n\n";
        $out .= "| Category | Count |\n|---|---|\n";
        foreach ($report['breakdown_by_category'] as $cat => $cnt) {
            $out .= "| `{$cat}` | {$cnt} |\n";
        }
        $out .= "\n";

        $out .= "## Breakdown by Policy Status\n\n";
        $out .= "| Policy Status | Count |\n|---|---|\n";
        foreach ($report['breakdown_by_status'] as $status => $cnt) {
            $out .= "| `{$status}` | {$cnt} |\n";
        }
        $out .= "\n";

        $out .= "## Breakdown by Severity\n\n";
        $out .= "| Severity | Count |\n|---|---|\n";
        foreach ($report['breakdown_by_severity'] as $sev => $cnt) {
            $out .= "| `{$sev}` | {$cnt} |\n";
        }
        $out .= "\n";

        $out .= "## Breakdown by Owner Layer\n\n";
        $out .= "| Owner Layer | Count |\n|---|---|\n";
        foreach ($report['breakdown_by_owner_layer'] as $owner => $cnt) {
            $out .= "| `{$owner}` | {$cnt} |\n";
        }
        $out .= "\n";

        if ($s['violations_count'] > 0) {
            $out .= "## Policy Violations ({$s['violations_count']})\n\n";
            $out .= "| File | Line:Col | Severity | Category | Literal | Proposed Target | Rationale |\n";
            $out .= "|---|---|---|---|---|---|---|\n";
            foreach ($report['violations'] as $v) {
                $lit = str_replace('|', '\|', mb_strimwidth($v['literal'], 0, 40, '...'));
                $out .= "| `{$v['file']}` | {$v['start_line']}:{$v['start_column']} | `{$v['severity']}` | `{$v['category']}` | `{$lit}` | `{$v['proposed_target']}` | {$v['rationale']} |\n";
            }
        } else {
            $out .= "> **Status**: 100% Clean! Zero policy violations detected.\n";
        }

        return $out;
    }

    private function renderCsvReport(array $report): string
    {
        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, ['file', 'start_line', 'start_column', 'end_line', 'end_column', 'severity', 'policy_status', 'category', 'owner_layer', 'proposed_target', 'literal', 'rationale', 'fingerprint']);

        $items = !empty($report['inventory']) ? $report['inventory'] : $report['violations'];
        foreach ($items as $item) {
            fputcsv($fp, [
                $item['file'],
                $item['start_line'],
                $item['start_column'],
                $item['end_line'],
                $item['end_column'],
                $item['severity'],
                $item['policy_status'],
                $item['category'],
                $item['owner_layer'],
                $item['proposed_target'],
                $item['literal'],
                $item['rationale'],
                $item['fingerprint'],
            ]);
        }

        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);
        return (string)$csv;
    }

    private function renderSarifReport(array $report): string
    {
        $sarifRules = [];
        $sarifResults = [];

        foreach (self::ALL_CATEGORIES as $cat) {
            $sarifRules[] = [
                'id' => "LIT-{$cat}",
                'name' => ucwords(str_replace('_', ' ', $cat)),
                'shortDescription' => [
                    'text' => "String literal policy category: {$cat}",
                ],
                'fullDescription' => [
                    'text' => "Enforces localization and anti-hardcoding policy for category {$cat}.",
                ],
            ];
        }

        foreach ($report['violations'] as $v) {
            $sarifLevel = match ($v['severity']) {
                self::SEV_CRITICAL, self::SEV_HIGH => 'error',
                self::SEV_MEDIUM => 'warning',
                default => 'note',
            };

            $sarifResults[] = [
                'ruleId' => "LIT-{$v['category']}",
                'level' => $sarifLevel,
                'message' => [
                    'text' => $v['rationale'] . ": \"{$v['literal']}\" (Target: {$v['proposed_target']})",
                ],
                'locations' => [
                    [
                        'physicalLocation' => [
                            'artifactLocation' => [
                                'uri' => $v['file'],
                            ],
                            'region' => [
                                'startLine' => $v['start_line'],
                                'startColumn' => $v['start_column'],
                                'endLine' => $v['end_line'],
                                'endColumn' => $v['end_column'],
                            ],
                        ],
                    ],
                ],
            ];
        }

        $sarif = [
            '$schema' => 'https://raw.githubusercontent.com/oasis-tcs/sarif-spec/master/Schemata/sarif-schema-2.1.0.json',
            'version' => '2.1.0',
            'runs' => [
                [
                    'tool' => [
                        'driver' => [
                            'name' => 'StringLiteralAuditor',
                            'version' => '2.0.0',
                            'informationUri' => 'https://github.com/randombirdeveloper/manux',
                            'rules' => $sarifRules,
                        ],
                    ],
                    'results' => $sarifResults,
                ],
            ],
        ];

        return json_encode($sarif, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function renderTextReport(array $report): string
    {
        $s = $report['summary'];
        $out = "===============================================================\n";
        $out .= "       STRING LITERAL & LOCALIZATION INVENTORY AUDITOR         \n";
        $out .= "===============================================================\n";
        $out .= sprintf(" Inspected Files    : %d\n", $s['total_inspected_files']);
        $out .= sprintf(" Total Literals     : %d\n", $s['total_literals_found']);
        $out .= sprintf(" Policy Violations  : %d\n", $s['violations_count']);
        $out .= sprintf(" Compliant          : %d\n", $s['compliant_count']);
        $out .= sprintf(" Review Required    : %d\n", $s['review_required_count']);
        $out .= sprintf(" Excluded           : %d\n", $s['excluded_count']);
        $out .= sprintf(" Scan Errors        : %d\n", $s['scan_errors_count']);
        $out .= "---------------------------------------------------------------\n";

        $out .= "Categorization Breakdown:\n";
        foreach ($report['breakdown_by_category'] as $cat => $cnt) {
            $out .= sprintf("  - %-28s: %d\n", $cat, $cnt);
        }

        $out .= "\nOwner Layer Breakdown:\n";
        foreach ($report['breakdown_by_owner_layer'] as $owner => $cnt) {
            $out .= sprintf("  - %-28s: %d\n", $owner, $cnt);
        }

        if ($s['violations_count'] > 0) {
            $out .= "\n---------------------------------------------------------------\n";
            $out .= sprintf(" Actionable Policy Violations (%d):\n", $s['violations_count']);
            $out .= "---------------------------------------------------------------\n";
            foreach ($report['violations'] as $v) {
                $out .= sprintf(
                    " [%s] %s:%d:%d -> \"%s\"\n     Category: %s | Target: %s | %s\n",
                    strtoupper($v['severity']),
                    $v['file'],
                    $v['start_line'],
                    $v['start_column'],
                    mb_strimwidth($v['literal'], 0, 55, '...'),
                    $v['category'],
                    $v['proposed_target'],
                    $v['rationale']
                );
                if (!empty($v['snippet'])) {
                    $out .= "     Context:\n" . $v['snippet'] . "\n";
                }
            }
        } else {
            $out .= "\n[SUCCESS] Zero policy violations detected! Repository is compliant.\n";
        }

        return $out;
    }
}

if (php_sapi_name() === 'cli' && isset($_SERVER['argv'][0]) && realpath($_SERVER['argv'][0]) === __FILE__) {
    $cliArgs = $_SERVER['argv'] ?? [];
    $options = [
        'json' => in_array('--json', $cliArgs, true),
        'markdown' => in_array('--markdown', $cliArgs, true),
        'csv' => in_array('--csv', $cliArgs, true),
        'sarif' => in_array('--sarif', $cliArgs, true),
        'raw' => in_array('--raw', $cliArgs, true),
        'violations' => in_array('--violations', $cliArgs, true),
        'strict' => in_array('--strict', $cliArgs, true),
        'include_comments' => in_array('--include-comments', $cliArgs, true),
        'context' => in_array('--context', $cliArgs, true),
        'category' => '',
        'severity' => '',
        'status' => '',
        'owner' => '',
        'path' => '',
        'scope' => 'runtime',
        'baseline' => '',
        'format' => 'text',
    ];

    foreach ($cliArgs as $arg) {
        if (str_starts_with($arg, '--category=')) {
            $options['category'] = substr($arg, 11);
        } elseif (str_starts_with($arg, '--severity=')) {
            $options['severity'] = substr($arg, 11);
        } elseif (str_starts_with($arg, '--status=')) {
            $options['status'] = substr($arg, 9);
        } elseif (str_starts_with($arg, '--owner=')) {
            $options['owner'] = substr($arg, 8);
        } elseif (str_starts_with($arg, '--path=')) {
            $options['path'] = substr($arg, 7);
        } elseif (str_starts_with($arg, '--scope=')) {
            $options['scope'] = substr($arg, 8);
        } elseif (str_starts_with($arg, '--baseline=')) {
            $options['baseline'] = substr($arg, 11);
        } elseif (str_starts_with($arg, '--format=')) {
            $options['format'] = substr($arg, 9);
        }
    }

    $auditor = new StringLiteralAuditor(dirname(__DIR__), $options);
    exit($auditor->run());
}
