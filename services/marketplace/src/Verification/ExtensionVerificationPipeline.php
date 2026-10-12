<?php

declare(strict_types=1);

namespace Marketplace\Verification;

use ZipArchive;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use App\Security\ExtensionSigner;

final class ExtensionVerificationPipeline
{
    private const MAX_UNCOMPRESSED_SIZE_BYTES = 52428800;
    private const MAX_COMPRESSION_RATIO = 100;
    private const FORBIDDEN_EXTENSIONS = ['exe', 'bat', 'sh', 'bin', 'dll', 'so', 'dylib', 'cmd', 'vbs', 'ps1'];
    private const SUPPORTED_CAPABILITIES = [
        'admin_routes', 'ai', 'database', 'filesystem', 'moderation', 'monitoring',
        'network', 'payment', 'queue', 'routes', 'search', 'system_settings',
        'translations', 'views',
    ];

    public function __construct(
        private readonly ?string $signingPrivateKey = null,
        private readonly string $keyId = 'manux-official-2026'
    ) {
    }

    public function runPipeline(string $packageZipPath, array $buildRecipe = []): array
    {
        $checks = [];
        $tempExtractDir = sys_get_temp_dir() . '/mkt_verify_' . bin2hex(random_bytes(8));
        mkdir($tempExtractDir, 0755, true);

        try {
            $archiveCheck = $this->checkArchiveSecurity($packageZipPath, $tempExtractDir);
            $checks[] = $archiveCheck;
            if ($archiveCheck['status'] === 'failed') {
                return [
                    'passed' => false,
                    'status' => 'automated_rejected',
                    'checks' => $checks,
                    'digest' => null,
                    'signature' => null,
                ];
            }

            $manifestCheck = $this->checkManifest($tempExtractDir);
            $checks[] = $manifestCheck;
            if ($manifestCheck['status'] === 'failed') {
                return [
                    'passed' => false,
                    'status' => 'automated_rejected',
                    'checks' => $checks,
                    'digest' => null,
                    'signature' => null,
                ];
            }

            $manifestData = $manifestCheck['data'];

            $syntaxCheck = $this->checkPhpSyntax($tempExtractDir);
            $checks[] = $syntaxCheck;

            $lockfileCheck = $this->checkLockfiles($tempExtractDir);
            $checks[] = $lockfileCheck;

            $capabilityCheck = $this->checkCapabilities($tempExtractDir, $manifestData);
            $checks[] = $capabilityCheck;

            $migrationCheck = $this->checkMigrations($tempExtractDir);
            $checks[] = $migrationCheck;

            $allPassed = true;
            foreach ($checks as $chk) {
                if ($chk['status'] === 'failed') {
                    $allPassed = false;
                    break;
                }
            }

            if (!$allPassed) {
                return [
                    'passed' => false,
                    'status' => 'automated_rejected',
                    'checks' => $checks,
                    'digest' => null,
                    'signature' => null,
                ];
            }

            $signer = new ExtensionSigner();
            $digest = $signer->calculateCanonicalDigest($tempExtractDir, $manifestData);

            $signature = null;
            if ($this->signingPrivateKey !== null && $this->signingPrivateKey !== '') {
                $integrity = $signer->signPackage($tempExtractDir, $manifestData, $this->signingPrivateKey, $this->keyId);
                $signature = (string)($integrity['signature'] ?? '');
                file_put_contents($tempExtractDir . '/extension.json', (string)json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            }

            return [
                'passed' => true,
                'status' => 'awaiting_human_review',
                'checks' => $checks,
                'digest' => $digest,
                'signature' => $signature,
                'manifest' => $manifestData,
            ];
        } finally {
            $this->recursiveDelete($tempExtractDir);
        }
    }

    private function checkArchiveSecurity(string $zipPath, string $targetDir): array
    {
        if (!file_exists($zipPath) || filesize($zipPath) === 0) {
            return [
                'name' => 'archive_security',
                'status' => 'failed',
                'error_code' => 'EMPTY_OR_MISSING_ARCHIVE',
                'details' => ['error_key' => 'EMPTY_OR_MISSING_ARCHIVE'],
            ];
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return [
                'name' => 'archive_security',
                'status' => 'failed',
                'error_code' => 'INVALID_ZIP_ARCHIVE',
                'details' => ['error_key' => 'INVALID_ZIP_ARCHIVE'],
            ];
        }

        $totalUncompressed = 0;
        $compressedSize = max(1, filesize($zipPath));

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                continue;
            }

            $name = str_replace('\\', '/', (string)$stat['name']);
            $operatingSystem = 0;
            $externalAttributes = 0;
            $hasExternalAttributes = $zip->getExternalAttributesIndex($i, $operatingSystem, $externalAttributes);
            if (str_contains($name, '../') || str_starts_with($name, '/') || str_starts_with($name, '..')) {
                $zip->close();
                return [
                    'name' => 'archive_security',
                    'status' => 'failed',
                    'error_code' => 'PATH_TRAVERSAL_DETECTED',
                    'details' => ['file' => $name],
                ];
            }

            $fileType = ($externalAttributes >> 16) & 0170000;
            if ($hasExternalAttributes && $operatingSystem === ZipArchive::OPSYS_UNIX && $fileType === 0120000) {
                $zip->close();
                return [
                    'name' => 'archive_security',
                    'status' => 'failed',
                    'error_code' => 'SYMBOLIC_LINK_DETECTED',
                    'details' => ['file' => $name],
                ];
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, self::FORBIDDEN_EXTENSIONS, true)) {
                $zip->close();
                return [
                    'name' => 'archive_security',
                    'status' => 'failed',
                    'error_code' => 'FORBIDDEN_EXECUTABLE_DETECTED',
                    'details' => ['file' => $name, 'extension' => $ext],
                ];
            }

            $totalUncompressed += (int)$stat['size'];
            if ($totalUncompressed > self::MAX_UNCOMPRESSED_SIZE_BYTES) {
                $zip->close();
                return [
                    'name' => 'archive_security',
                    'status' => 'failed',
                    'error_code' => 'ZIP_SIZE_LIMIT_EXCEEDED',
                    'details' => ['total_size' => $totalUncompressed],
                ];
            }
        }

        if (($totalUncompressed / $compressedSize) > self::MAX_COMPRESSION_RATIO) {
            $zip->close();
            return [
                'name' => 'archive_security',
                'status' => 'failed',
                'error_code' => 'ZIP_BOMB_RATIO_EXCEEDED',
                'details' => ['ratio' => $totalUncompressed / $compressedSize],
            ];
        }

        $zip->extractTo($targetDir);
        $zip->close();

        return [
            'name' => 'archive_security',
            'status' => 'passed',
            'error_code' => null,
            'details' => ['total_files' => $zip->numFiles, 'uncompressed_bytes' => $totalUncompressed],
        ];
    }

    private function checkManifest(string $dir): array
    {
        $manifestPath = $dir . '/extension.json';
        if (!file_exists($manifestPath)) {
            $subdirs = glob($dir . '/*', GLOB_ONLYDIR) ?: [];
            if (count($subdirs) === 1 && file_exists($subdirs[0] . '/extension.json')) {
                $manifestPath = $subdirs[0] . '/extension.json';
            } else {
                return [
                    'name' => 'manifest_schema',
                    'status' => 'failed',
                    'error_code' => 'MISSING_EXTENSION_JSON',
                    'details' => ['message' => 'extension.json was not found at archive root'],
                ];
            }
        }

        $manifestData = json_decode((string)file_get_contents($manifestPath), true);
        if (!is_array($manifestData)) {
            return [
                'name' => 'manifest_schema',
                'status' => 'failed',
                'error_code' => 'INVALID_JSON_MANIFEST',
                'details' => ['message' => 'extension.json contains invalid JSON syntax'],
            ];
        }

        $required = ['id', 'name', 'version', 'contractVersion'];
        foreach ($required as $field) {
            if (empty($manifestData[$field]) || !is_string($manifestData[$field])) {
                return [
                    'name' => 'manifest_schema',
                    'status' => 'failed',
                    'error_code' => 'MISSING_REQUIRED_MANIFEST_FIELD',
                    'details' => ['field' => $field],
                ];
            }
        }

        if (preg_match('/^[a-z][a-z0-9_-]*$/', (string)$manifestData['id']) !== 1) {
            return [
                'name' => 'manifest_schema',
                'status' => 'failed',
                'error_code' => 'INVALID_EXTENSION_ID_FORMAT',
                'details' => ['id' => $manifestData['id']],
            ];
        }

        if (preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+(-[a-zA-Z0-9.]+)?$/', (string)$manifestData['version']) !== 1) {
            return [
                'name' => 'manifest_schema',
                'status' => 'failed',
                'error_code' => 'INVALID_SEMVER_VERSION',
                'details' => ['version' => $manifestData['version']],
            ];
        }

        if (($manifestData['contractVersion'] ?? null) !== '3.0') {
            return [
                'name' => 'manifest_schema',
                'status' => 'failed',
                'error_code' => 'UNSUPPORTED_CONTRACT_VERSION',
                'details' => ['contract_version' => $manifestData['contractVersion']],
            ];
        }

        return [
            'name' => 'manifest_schema',
            'status' => 'passed',
            'error_code' => null,
            'details' => ['id' => $manifestData['id'], 'version' => $manifestData['version']],
            'data' => $manifestData,
        ];
    }

    private function checkPhpSyntax(string $dir): array
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        $syntaxErrors = [];
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $output = [];
                $returnCode = 0;
                exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getRealPath()) . ' 2>&1', $output, $returnCode);
                if ($returnCode !== 0) {
                    $syntaxErrors[] = [
                        'file' => substr($file->getRealPath(), strlen($dir) + 1),
                        'output' => implode("\n", $output),
                    ];
                }
            }
        }

        if (!empty($syntaxErrors)) {
            return [
                'name' => 'php_syntax',
                'status' => 'failed',
                'error_code' => 'PHP_SYNTAX_ERROR',
                'details' => ['errors' => $syntaxErrors],
            ];
        }

        return [
            'name' => 'php_syntax',
            'status' => 'passed',
            'error_code' => null,
            'details' => ['status_key' => 'SYNTAX_CHECK_PASSED'],
        ];
    }

    private function checkLockfiles(string $dir): array
    {
        $hasComposerJson = file_exists($dir . '/composer.json');
        $hasComposerLock = file_exists($dir . '/composer.lock');

        if ($hasComposerJson && !$hasComposerLock) {
            return [
                'name' => 'dependency_lockfile',
                'status' => 'failed',
                'error_code' => 'MISSING_COMPOSER_LOCK',
                'details' => ['message' => 'composer.lock is required when composer.json is present'],
            ];
        }

        return [
            'name' => 'dependency_lockfile',
            'status' => 'passed',
            'error_code' => null,
            'details' => ['composer_lock' => $hasComposerLock],
        ];
    }

    private function checkCapabilities(string $dir, array $manifest): array
    {
        $declaredCapabilities = (array)($manifest['capabilities'] ?? []);
        $invalidCapabilities = array_values(array_filter(
            $declaredCapabilities,
            static fn (mixed $capability): bool => !is_string($capability) || !in_array($capability, self::SUPPORTED_CAPABILITIES, true)
        ));
        if ($invalidCapabilities !== [] || count($declaredCapabilities) !== count(array_unique($declaredCapabilities))) {
            return [
                'name' => 'capability_verification',
                'status' => 'failed',
                'error_code' => 'INVALID_CAPABILITY_DECLARATION',
                'details' => ['invalid' => $invalidCapabilities],
            ];
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $code = (string)file_get_contents($file->getRealPath());
            if (preg_match('/\b(?:exec|shell_exec|system|passthru|proc_open|popen)\s*\(/i', $code) === 1) {
                return [
                    'name' => 'capability_verification',
                    'status' => 'failed',
                    'error_code' => 'FORBIDDEN_PROCESS_EXECUTION',
                    'details' => ['file' => substr($file->getRealPath(), strlen($dir) + 1)],
                ];
            }
        }

        return [
            'name' => 'capability_verification',
            'status' => 'passed',
            'error_code' => null,
            'details' => ['declared' => $declaredCapabilities],
        ];
    }

    private function checkMigrations(string $dir): array
    {
        $migrationsDir = $dir . '/database/migrations';
        if (!is_dir($migrationsDir)) {
            return [
                'name' => 'migration_contract',
                'status' => 'passed',
                'error_code' => null,
                'details' => ['has_migrations' => false],
            ];
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($migrationsDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        $migrationFiles = [];
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $code = (string)file_get_contents($file->getRealPath());
                if (!str_contains($code, 'function up') || !str_contains($code, 'function down')) {
                    return [
                        'name' => 'migration_contract',
                        'status' => 'failed',
                        'error_code' => 'IRREVERSIBLE_MIGRATION',
                        'details' => ['file' => $file->getFilename(), 'message' => 'Migration must implement both up() and down() methods'],
                    ];
                }
                $migrationFiles[] = $file->getFilename();
            }
        }

        return [
            'name' => 'migration_contract',
            'status' => 'passed',
            'error_code' => null,
            'details' => ['migrations_count' => count($migrationFiles)],
        ];
    }

    private function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getRealPath());
            } else {
                unlink($item->getRealPath());
            }
        }
        rmdir($dir);
    }
}
