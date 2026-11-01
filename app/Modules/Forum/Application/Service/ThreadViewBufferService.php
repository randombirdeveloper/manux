<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Query\QueryBuilder;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use Throwable;

final class ThreadViewBufferService
{
    private array $buffer = [];

    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function recordView(int $threadId, int $delta = 1, string $tenantId = 'default'): void
    {
        if ($threadId <= 0 || $delta <= 0) {
            return;
        }

        $this->buffer[$tenantId][$threadId] = ($this->buffer[$tenantId][$threadId] ?? 0) + $delta;

        if ($this->entityStore === null) {
            return;
        }

        try {
            $now = date('Y-m-d H:i:s');
            $writeQb = $this->entityStore->query('thread_view_buffer');
            if (!$writeQb instanceof QueryBuilder) {
                return;
            }
            $affected = $writeQb
                ->where('thread_id', $threadId)
                ->where('tenant_id', $tenantId)
                ->increment('views_delta', $delta, ['updated_at' => $now]);

            if ($affected === 0) {
                $upsertQb = $this->entityStore->query('thread_view_buffer');
                if ($upsertQb instanceof QueryBuilder) {
                    $upsertQb->upsert([
                        'thread_id' => $threadId,
                        'tenant_id' => $tenantId,
                        'views_delta' => $this->buffer[$tenantId][$threadId],
                        'updated_at' => $now,
                    ], ['tenant_id', 'thread_id'], ['views_delta', 'updated_at']);
                }
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function getBufferedDelta(int $threadId, string $tenantId = 'default'): int
    {
        return (int)($this->buffer[$tenantId][$threadId] ?? 0);
    }

    public function flush(?string $tenantId = null): int
    {
        $flushedThreads = 0;

        if ($this->entityStore !== null) {
            try {
                $qb = $this->entityStore->query('thread_view_buffer')->select('*');
                if ($tenantId !== null && $tenantId !== '') {
                    $qb->where('tenant_id', $tenantId);
                }
                $rows = $qb->get();
                foreach ($rows as $row) {
                    $data = is_object($row) ? get_object_vars($row) : (array)$row;
                    $tid = (int)($data['thread_id'] ?? 0);
                    $tTenant = (string)($data['tenant_id'] ?? 'default');
                    $delta = (int)($data['views_delta'] ?? 0);
                    if ($tid > 0 && $delta > 0) {
                        $this->buffer[$tTenant][$tid] = max((int)($this->buffer[$tTenant][$tid] ?? 0), $delta);
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $tenantsToFlush = $tenantId !== null && $tenantId !== ''
            ? [$tenantId => $this->buffer[$tenantId] ?? []]
            : $this->buffer;

        $useBulkIncrement = $this->entityStore !== null
            && ($this->threads === null || $this->threads instanceof EntityManagerThreadRepository);

        foreach ($tenantsToFlush as $tId => $threadDeltas) {
            $flushedIdsForTenant = [];
            $threadIdsByDelta = [];

            foreach ($threadDeltas as $tid => $rawDelta) {
                $delta = (int)$rawDelta;
                if ($delta <= 0) {
                    continue;
                }

                $threadId = (int)$tid;
                $flushedIdsForTenant[] = $threadId;
                unset($this->buffer[$tId][$tid]);

                if ($useBulkIncrement) {
                    $threadIdsByDelta[$delta][] = $threadId;
                    continue;
                }

                if ($this->threads !== null) {
                    $thread = $this->threads->find($threadId);
                    if ($thread instanceof Thread) {
                        $thread->views = max(0, $thread->views + $delta);
                        $this->threads->save($thread);
                        $flushedThreads++;
                    }
                }
            }

            if ($useBulkIncrement && $this->entityStore !== null) {
                foreach ($threadIdsByDelta as $deltaAmount => $ids) {
                    try {
                        $flushedThreads += $this->entityStore->increment(Thread::class, 'views', (int)$deltaAmount, ['id' => $ids]);
                    } catch (Throwable $e) {
                        error_log($e->getMessage());
                    }
                }
            }

            if ($this->entityStore !== null && $flushedIdsForTenant !== []) {
                try {
                    $delQb = $this->entityStore->query('thread_view_buffer');
                    if ($delQb instanceof QueryBuilder) {
                        $delQb
                            ->whereIn('thread_id', $flushedIdsForTenant)
                            ->where('tenant_id', (string)$tId)
                            ->delete();
                    }
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                }
            }
        }

        return $flushedThreads;
    }
}
