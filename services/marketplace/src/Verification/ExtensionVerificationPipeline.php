<?php

declare(strict_types=1);

namespace Marketplace\Verification;

use App\Security\ExtensionSigner;
use Framework\Constants\ExtensionConstant;
use Framework\Engine\ManifestValidator;
use Marketplace\Domain\Enums\ExtensionVersionStatus;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ExtensionVerificationPipeline
{
    private readonly ArchiveSecurityInspector $archiveInspector;

    public function __construct(
        private readonly ?string $signingPrivateKey = null,
        private readonly string $keyId = 'manux-official-2026'
    ) {
        $this->archiveInspector = new ArchiveSecurityInspector();
    }

    public function runPipeline(string $packageZipPath, array $buildRecipe = []): array
    {
        $checks = [];
        $tempExtractDir = sys_get_temp_dir() . '/mkt_verify_' . bin2hex(random_bytes(8));
        mkdir($tempExtractDir, 0755, true);

        try {
            $archiveCheck = $this->archiveInspector->inspectAndExtract($packageZipPath, $tempExtractDir);
            $checks[] = $archiveCheck;
            if ($archiveCheck['status'] === 'failed') {
                return [
                    'passed' => false,
                    'status' => ExtensionVersionStatus::AUTOMATED_REJECTED->value,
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
                    'status' => ExtensionVersionStatus::AUTOMATED_REJECTED->value,
                    'checks' => $checks,
                    'digest' => null,
                    'signature' => null,
                ];
            }

            $manifestData = $manifestCheck['data'];

            $checks[] = $this->checkPhpSyntax($tempExtractDir);
            $checks[] = $this->checkLockfiles($tempExtractDir);
            $checks[] = $this->checkCapabilities($tempExtractDir, $manifestData);
            $checks[] = $this->checkMigrations($tempExtractDir);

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
                    'status' => ExtensionVersionStatus::AUTOMATED_REJECTED->value,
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
                'status' => ExtensionVersionStatus::AWAITING_HUMAN_REVIEW->value,
                'checks' => $checks,
                'digest' => $digest,
                'signature' => $signature,
                'manifest' => $manifestData,
            ];
        } finally {
            $this->archiveInspector->recursiveDelete($tempExtractDir);
        }
    }

    private function failedCheck(string $name, string $errorCode, array $details): array
    {
        return ['name' => $name, 'status' => 'failed', 'error_code' => $errorCode, 'details' => $details];
    }

    private function passedCheck(string $name, array $details, ?array $data = null): array
    {
        $res = ['name' => $name, 'status' => 'passed', 'error_code' => null, 'details' => $details];
        if ($data !== null) {
            $res['data'] = $data;
        }
        return $res;
    }

    private function checkManifest(string $dir): array
    {
        $manifestPath = $dir . '/extension.json';
        if (!file_exists($manifestPath)) {
            $subdirs = glob($dir . '/*', GLOB_ONLYDIR) ?: [];
            if (count($subdirs) === 1 && file_exists($subdirs[0] . '/extension.json')) {
                $manifestPath = $subdirs[0] . '/extension.json';
            } else {
                return $this->failedCheck('manifest_schema', 'MISSING_EXTENSION_JSON', ['message' => 'extension.json was not found at archive root']);
            }
        }

        $manifestData = json_decode((string)file_get_contents($manifestPath), true);
        if (!is_array($manifestData)) {
            return $this->failedCheck('manifest_schema', 'INVALID_JSON_MANIFEST', ['message' => 'extension.json contains invalid JSON syntax']);
        }

        try {
            ManifestValidator::validateRawManifest($manifestData);
        } catch (\Throwable $exception) {
            return $this->failedCheck('manifest_schema', 'INVALID_V4_MANIFEST', ['message' => $exception->getMessage()]);
        }

        if (preg_match('/^[a-z][a-z0-9_]*$/', (string)$manifestData['id']) !== 1) {
            return $this->failedCheck('manifest_schema', 'INVALID_EXTENSION_ID_FORMAT', ['id' => $manifestData['id']]);
        }

        if (preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+(-[a-zA-Z0-9.]+)?$/', (string)$manifestData['version']) !== 1) {
            return $this->failedCheck('manifest_schema', 'INVALID_SEMVER_VERSION', ['version' => $manifestData['version']]);
        }

        return $this->passedCheck(
            'manifest_schema',
            ['id' => $manifestData['id'], 'version' => $manifestData['version']],
            $manifestData
        );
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
            return $this->failedCheck('php_syntax', 'PHP_SYNTAX_ERROR', ['errors' => $syntaxErrors]);
        }

        return $this->passedCheck('php_syntax', ['status_key' => 'SYNTAX_CHECK_PASSED']);
    }

    private function checkLockfiles(string $dir): array
    {
        $hasComposerJson = file_exists($dir . '/composer.json');
        $hasComposerLock = file_exists($dir . '/composer.lock');

        if ($hasComposerJson && !$hasComposerLock) {
            return $this->failedCheck('dependency_lockfile', 'MISSING_COMPOSER_LOCK', ['message' => 'composer.lock is required when composer.json is present']);
        }

        return $this->passedCheck('dependency_lockfile', ['composer_lock' => $hasComposerLock]);
    }

    private function checkCapabilities(string $dir, array $manifest): array
    {
        $declaredCapabilities = (array)($manifest['capabilities'] ?? []);
        $invalidCapabilities = array_values(array_filter(
            $declaredCapabilities,
            static fn (mixed $capability): bool => !is_string($capability) || !in_array($capability, ExtensionConstant::SUPPORTED_CAPABILITIES, true)
        ));
        if ($invalidCapabilities !== [] || count($declaredCapabilities) !== count(array_unique($declaredCapabilities))) {
            return $this->failedCheck('capability_verification', 'INVALID_CAPABILITY_DECLARATION', ['invalid' => $invalidCapabilities]);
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
            if (preg_match('/\\\\?\b(?:exec|shell_exec|system|passthru|proc_open|popen|pcntl_exec|eval|assert|create_function)\s*\(/i', $code) === 1) {
                return $this->failedCheck('capability_verification', 'FORBIDDEN_PROCESS_EXECUTION', ['file' => substr($file->getRealPath(), strlen($dir) + 1)]);
            }
        }

        return $this->passedCheck('capability_verification', ['declared' => $declaredCapabilities]);
    }

    private function checkMigrations(string $dir): array
    {
        $migrationsDir = $dir . '/database/migrations';
        if (!is_dir($migrationsDir)) {
            return $this->passedCheck('migration_contract', ['has_migrations' => false]);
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
                    return $this->failedCheck(
                        'migration_contract',
                        'IRREVERSIBLE_MIGRATION',
                        ['file' => $file->getFilename(), 'message' => 'Migration must implement both up() and down() methods']
                    );
                }
                $migrationFiles[] = $file->getFilename();
            }
        }

        return $this->passedCheck('migration_contract', ['migrations_count' => count($migrationFiles)]);
    }
}
