<?php

declare(strict_types=1);

namespace App\Application\Admin\Outbox;

use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class OutboxCommandService
{
    public function __construct(
        private readonly OutboxRepositoryInterface $outbox,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function retry(int $id): bool
    {
        return $this->transactional(fn (): bool => $this->outbox->retry($id));
    }

    public function purge(): int
    {
        return $this->transactional(fn (): int => $this->outbox->purgeProcessed());
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }

        return $callback();
    }
}
