<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\TransactionPortInterface;
use App\Database\Connection;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class DatabaseTransactionManager implements TransactionManagerInterface, TransactionPortInterface
{
    public function __construct(
        private Connection $connection,
        private ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function transactional(callable $operation): mixed
    {
        return $this->run($operation);
    }

    public function run(callable $operation): mixed
    {
        $alreadyInTransaction = $this->connection->inTransaction();
        if (!$alreadyInTransaction) {
            $this->connection->beginTransaction();
        }

        try {
            $result = $operation();
            if ($this->entityStore !== null) {
                $this->entityStore->flush();
            }
            if (!$alreadyInTransaction) {
                $this->connection->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            if (!$alreadyInTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            if ($this->entityStore !== null) {
                $this->entityStore->clear();
            }
            throw $e;
        }
    }
}
