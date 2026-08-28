<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\I18n\Translator;
use Database\Seeders\DatabaseSeeder;
use Throwable;

final class SeedCommand implements CommandInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Translator $translator = new Translator(),
        private readonly DatabaseSeeder $seeder = new DatabaseSeeder()
    ) {
    }

    public function getName(): string
    {
        return 'db:seed';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.db_seed_desc');
    }

    public function execute(array $args = []): int
    {
        try {
            $this->seeder->run(new EntityManager($this->connection));
            fwrite(STDOUT, $this->translator->trans('cli.seed_success') . PHP_EOL);
            return 0;
        } catch (Throwable $exception) {
            $message = $this->translator->trans($exception->getMessage());
            fwrite(STDERR, $this->translator->trans('cli.seed_failed', ['error' => $message]) . PHP_EOL);
            return 1;
        }
    }
}
