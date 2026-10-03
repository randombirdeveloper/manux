<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\I18n\Translator;
use Framework\Adapter\Database\MigrationCoordinator;
use Framework\Adapter\Source\LocalDirectoryExtensionSource;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Throwable;

final class ExtensionMigrateCommand implements CommandInterface
{
    private Connection $connection;
    private Translator $translator;
    private MigrationCoordinator $coordinator;

    public function __construct(
        Connection $connection,
        Translator $translator,
        ?MigrationCoordinator $coordinator = null
    ) {
        $this->connection = $connection;
        $this->translator = $translator;
        $this->coordinator = $coordinator ?? new MigrationCoordinator();
    }

    public function getName(): string
    {
        return 'extension:migrate';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.extension_migrate_desc');
    }

    public function execute(array $args): int
    {
        try {
            $source = new LocalDirectoryExtensionSource([
                \App\Core\Path::app('Modules'),
                \App\Core\Path::app('Plugins'),
                \App\Core\Path::base('plugins'),
            ]);

            $migrationsByExtension = [];
            foreach ($source->discover() as $manifest) {
                $providerClass = $manifest->getProviderClass();
                if (class_exists($providerClass)) {
                    $provider = new $providerClass();
                    if ($provider instanceof MigrationContributorInterface) {
                        $migrationsByExtension[$manifest->getId()] = $provider->migrations();
                    }
                }
            }

            $pdo = $this->connection->getPdo();
            if (!$pdo instanceof \PDO) {
                fwrite(STDERR, $this->translator->trans('cli.extension_migration_failed', ['error' => $this->translator->trans('cli.extension_migration_pdo_required')]) . PHP_EOL);
                return 1;
            }
            $applied = $this->coordinator->migrate($pdo, $migrationsByExtension);

            $key = $applied === [] ? 'cli.extension_migration_up_to_date' : 'cli.extension_migration_applied';
            fwrite(STDOUT, $this->translator->trans($key, ['count' => count($applied)]) . PHP_EOL);

            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, $this->translator->trans('cli.extension_migration_failed', ['error' => $exception->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
