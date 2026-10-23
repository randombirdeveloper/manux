<?php

declare(strict_types=1);

namespace App\Installer\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Installer\Services\DatabaseTester;
use App\Installer\Services\EnvironmentWriter;
use App\Installer\Services\InstallerExecutionService;
use App\Installer\Services\InstallViewRenderer;
use App\Installer\Services\RequirementChecker;
use Throwable;

final class InstallController
{
    private RequirementChecker $requirementChecker;
    private DatabaseTester $databaseTester;
    private EnvironmentWriter $environmentWriter;
    private InstallViewRenderer $viewRenderer;
    private InstallerExecutionService $executionService;
    private string $baseDir;

    public function __construct(
        ?RequirementChecker $requirementChecker = null,
        ?DatabaseTester $databaseTester = null,
        ?EnvironmentWriter $environmentWriter = null,
        ?string $baseDir = null,
        ?InstallViewRenderer $viewRenderer = null,
        ?InstallerExecutionService $executionService = null
    ) {
        $this->requirementChecker = $requirementChecker ?? new RequirementChecker();
        $this->databaseTester = $databaseTester ?? new DatabaseTester();
        $this->environmentWriter = $environmentWriter ?? new EnvironmentWriter();
        $this->baseDir = $baseDir ?? \App\Core\Path::base();
        $this->viewRenderer = $viewRenderer ?? new InstallViewRenderer();
        $this->executionService = $executionService ?? new InstallerExecutionService($this->environmentWriter, $this->baseDir);
    }

    public function handle(Psr7Request $request): Psr7Response
    {
        $installedFile = $this->baseDir . '/storage/framework/installed.json';
        $envFile = $this->baseDir . '/.env';
        if (file_exists($installedFile) || file_exists($envFile)) {
            return new Psr7Response(302, ['Location' => '/'], '');
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $path = $request->getUri()->getPath();
        $method = strtoupper($request->getMethod());

        if (isset($_GET['lang'])) {
            $lang = (string)$_GET['lang'];
            if (in_array($lang, ['en', 'tr', 'de'], true)) {
                $_SESSION['installer_locale'] = $lang;
            }
        }

        if ($path === '/install/test-db' && $method === 'POST') {
            return $this->testDatabaseConnection($request);
        }

        if (preg_match('#^/install/step/(\d+)#', $path, $matches)) {
            $step = (int)$matches[1];
            if ($method === 'POST') {
                return $this->processStep($request, $step);
            }
            return $this->renderStep($step);
        }

        return new Psr7Response(302, ['Location' => '/install/step/1'], '');
    }

    private function testDatabaseConnection(Psr7Request $request): Psr7Response
    {
        $body = $this->parseRequestBody($request);
        $result = $this->databaseTester->testConnection($body);
        return new Psr7Response(
            $result['success'] ? 200 : 400,
            ['Content-Type' => 'application/json'],
            (string)json_encode($result, JSON_UNESCAPED_UNICODE)
        );
    }

    private function processStep(Psr7Request $request, int $step): Psr7Response
    {
        $body = $this->parseRequestBody($request);

        if ($step === 1) {
            $req = $this->requirementChecker->check($this->baseDir);
            if (!$req['passed']) {
                return $this->renderStep(1, __('errors.validation_failed'));
            }
            return new Psr7Response(302, ['Location' => '/install/step/2'], '');
        }

        if ($step === 2) {
            $driver = strtolower(trim((string)($body['driver'] ?? 'mariadb')));
            if (!in_array($driver, ['mariadb', 'mysql', 'sqlite'], true)) {
                $driver = 'mariadb';
            }
            $body['driver'] = $driver;
            if ($driver === 'sqlite' && trim((string)($body['database'] ?? '')) === '') {
                $body['database'] = 'storage/database.sqlite';
            }

            $testResult = $this->databaseTester->testConnection($body);
            if (!$testResult['success']) {
                return $this->renderStep(2, (string)($testResult['error'] ?? __('errors.database_driver_mismatch')));
            }

            $_SESSION['installer_db'] = [
                'driver' => $driver,
                'host' => $body['host'] ?? '127.0.0.1',
                'port' => (int)($body['port'] ?? 3306),
                'database' => $body['database'] ?? '',
                'username' => $body['username'] ?? '',
                'password' => $body['password'] ?? '',
            ];

            return new Psr7Response(302, ['Location' => '/install/step/3'], '');
        }

        if ($step === 3) {
            return $this->processStep3($body);
        }

        if ($step === 4) {
            return $this->processStep4();
        }

        return new Psr7Response(302, ['Location' => '/install/step/1'], '');
    }

    private function processStep3(array $body): Psr7Response
    {
        $username = trim((string)($body['admin_username'] ?? ''));
        $email = trim((string)($body['admin_email'] ?? ''));
        $password = (string)($body['admin_password'] ?? '');
        $passwordConfirm = (string)($body['admin_password_confirm'] ?? '');
        $siteName = trim((string)($body['site_name'] ?? 'Manux Forum'));
        $siteUrl = rtrim((string)($body['site_url'] ?? 'http://127.0.0.1:8000'), '/');

        if ($username === '' || strlen($username) < 3) {
            return $this->renderStep(3, __('validation.min', ['field' => __('installer.admin_username'), 'min' => 3]));
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->renderStep(3, __('validation.email', ['attribute' => __('installer.admin_email')]));
        }

        if (strlen($password) < 12) {
            return $this->renderStep(3, __('validation.min', ['field' => __('installer.admin_password'), 'min' => 12]));
        }

        if ($password !== $passwordConfirm) {
            return $this->renderStep(3, __('validation.confirmed', ['attribute' => __('installer.admin_password')]));
        }

        $_SESSION['installer_site'] = [
            'site_name' => $siteName,
            'site_url' => $siteUrl,
            'admin_username' => $username,
            'admin_email' => $email,
            'admin_password' => $password,
        ];

        return new Psr7Response(302, ['Location' => '/install/step/4'], '');
    }

    private function processStep4(): Psr7Response
    {
        $dbConfig = (array)($_SESSION['installer_db'] ?? []);
        $siteConfig = (array)($_SESSION['installer_site'] ?? []);
        $locale = (string)($_SESSION['installer_locale'] ?? 'en');

        if (empty($dbConfig) || empty($siteConfig)) {
            return new Psr7Response(302, ['Location' => '/install/step/1'], '');
        }

        try {
            $this->executionService->execute($dbConfig, $siteConfig, $locale);
            unset($_SESSION['installer_db'], $_SESSION['installer_site']);
            return new Psr7Response(302, ['Location' => '/install/step/5'], '');
        } catch (Throwable $e) {
            return $this->renderStep(4, $e->getMessage());
        }
    }

    private function renderStep(int $step, ?string $errorMessage = null): Psr7Response
    {
        $requirements = $this->requirementChecker->check($this->baseDir);
        $currentLocale = (string)($_SESSION['installer_locale'] ?? 'en');
        $html = $this->viewRenderer->render($step, $requirements, $currentLocale, $errorMessage, $this->baseDir);
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function parseRequestBody(Psr7Request $request): array
    {
        $parsed = $request->getParsedBody();
        if (is_array($parsed) && !empty($parsed)) {
            return $parsed;
        }

        $raw = (string)$request->getBody();
        if ($raw !== '') {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                return $json;
            }
            parse_str($raw, $result);
            return is_array($result) ? $result : [];
        }

        return $_POST;
    }
}
