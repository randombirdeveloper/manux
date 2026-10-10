<?php

declare(strict_types=1);

namespace App\Application\Admin\Outbox;

use App\Domain\Entities\OutboxMessage;
use App\Domain\Enums\OutboxStatus;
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

    public function retryAllDeadLetter(): int
    {
        return $this->transactional(function (): int {
            $messages = $this->outbox->findBy(['status' => OutboxStatus::DEAD_LETTER->value]);
            $count = 0;
            foreach ($messages as $msg) {
                if ($msg instanceof OutboxMessage && $msg->id !== null) {
                    if ($this->outbox->retry($msg->id)) {
                        $count++;
                    }
                }
            }
            return $count;
        });
    }

    public function delete(int $id): bool
    {
        return $this->transactional(function () use ($id): bool {
            $msg = $this->outbox->find($id);
            if ($msg instanceof OutboxMessage) {
                $this->outbox->delete($msg);
                return true;
            }
            return false;
        });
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
