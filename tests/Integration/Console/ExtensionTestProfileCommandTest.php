<?php

declare(strict_types=1);

namespace Tests\Integration\Console;

use App\Console\Commands\ExtensionTestProfileCommand;
use App\Core\Container;
use App\Core\Path;
use App\Database\Connection;
use App\I18n\Translator;
use Framework\Adapter\Database\MigrationCoordinator;
use Framework\Adapter\State\InMemoryExtensionStateStore;
use Framework\Contracts\Extension\ExtensionScope;
use PDO;
use PHPUnit\Framework\TestCase;

final class ExtensionTestProfileCommandTest extends TestCase
{
    private InMemoryExtensionStateStore $stateStore;
    private Connection $connection;
    private Translator $translator;
    private string $backupFile;
    private ?string $originalEnv = null;
    private mixed $stdout;
    private mixed $stderr;

    protected function setUp(): void
    {
        $this->originalEnv = $_ENV['APP_ENV'] ?? null;
        $_ENV['APP_ENV'] = 'testing';

        $this->stateStore = new InMemoryExtensionStateStore();
        $pdo = new PDO('sqlite::memory:');
        $this->connection = new Connection($pdo);
        $this->translator = new Translator();

        $container = new Container();
        $container->instance(Connection::class, $this->connection);
        Container::setInstance($container);

        $this->stdout = fopen('php://memory', 'r+');
        $this->stderr = fopen('php://memory', 'r+');

        $this->backupFile = Path::storage('framework/extension-test-profile.json');
        if (file_exists($this->backupFile)) {
            @unlink($this->backupFile);
        }
    }

    protected function tearDown(): void
    {
        if (is_resource($this->stdout)) {
            fclose($this->stdout);
        }
        if (is_resource($this->stderr)) {
            fclose($this->stderr);
        }
        if (file_exists($this->backupFile)) {
            @unlink($this->backupFile);
        }
        if ($this->originalEnv !== null) {
            $_ENV['APP_ENV'] = $this->originalEnv;
        } else {
            unset($_ENV['APP_ENV']);
        }
    }

    private function createCommand(): ExtensionTestProfileCommand
    {
        return new ExtensionTestProfileCommand(
            $this->stateStore,
            $this->translator,
            $this->connection,
            new MigrationCoordinator(),
            $this->stdout,
            $this->stderr
        );
    }

    private function getOutput(): string
    {
        rewind($this->stdout);
        return stream_get_contents($this->stdout) ?: '';
    }

    public function testStatusActionOutputsCorrectCounters(): void
    {
        $command = $this->createCommand();
        $exitCode = $command->execute(['status']);
        $output = $this->getOutput();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Target Plugins:', $output);
        self::assertStringContainsString('Active:', $output);
        self::assertStringContainsString('Disabled:', $output);
    }

    public function testEnableActionDryRunDoesNotMutate(): void
    {
        $initialSnapshot = $this->stateStore->read(ExtensionScope::global());

        $command = $this->createCommand();
        $exitCode = $command->execute(['enable', '--dry-run']);
        $output = $this->getOutput();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('DRY-RUN', $output);
        self::assertFileDoesNotExist($this->backupFile);

        $currentSnapshot = $this->stateStore->read(ExtensionScope::global());
        self::assertSame($initialSnapshot->getOverrides(), $currentSnapshot->getOverrides());
    }

    public function testEnableAndRestoreLifecycle(): void
    {
        $command = $this->createCommand();
        $exitCodeEnable = $command->execute(['enable']);

        self::assertSame(0, $exitCodeEnable);
        self::assertFileExists($this->backupFile);

        $enabledSnapshot = $this->stateStore->read(ExtensionScope::global());
        $overrides = $enabledSnapshot->getOverrides();
        self::assertArrayHasKey('forum_overview', $overrides);
        self::assertTrue($overrides['forum_overview']);

        $exitCodeRestore = $command->execute(['restore']);

        self::assertSame(0, $exitCodeRestore);
        self::assertFileDoesNotExist($this->backupFile);

        $restoredSnapshot = $this->stateStore->read(ExtensionScope::global());
        self::assertEmpty($restoredSnapshot->getOverrides());
    }

    public function testProductionEnvironmentRejectsExecution(): void
    {
        $_ENV['APP_ENV'] = 'production';

        $command = $this->createCommand();
        $exitCode = $command->execute(['enable']);

        self::assertSame(1, $exitCode);
    }

    public function testUnknownActionReturnsError(): void
    {
        $command = $this->createCommand();
        $exitCode = $command->execute(['non-existent-action']);

        self::assertSame(1, $exitCode);
    }
}
