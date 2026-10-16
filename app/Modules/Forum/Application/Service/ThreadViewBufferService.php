<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Query\QueryBuilder;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\ThreadRepositoryInterface;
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
            $qb = $this->entityStore->query('thread_view_buffer');
            $existing = $qb
                ->select('views_delta')
                ->where('thread_id', $threadId)
                ->where('tenant_id', $tenantId)
                ->first();

            $now = date('Y-m-d H:i:s');
            $writeQb = $this->entityStore->query('thread_view_buffer');
            if (!$writeQb instanceof QueryBuilder) {
                return;
            }
            if ($existing !== null) {
                $currentDelta = (int)($existing['views_delta'] ?? 0);
                $writeQb
                    ->where('thread_id', $threadId)
                    ->where('tenant_id', $tenantId)
                    ->update([
                        'views_delta' => $currentDelta + $delta,
                        'updated_at' => $now,
                    ]);
            } else {
                $writeQb->insert([
                    'thread_id' => $threadId,
                    'tenant_id' => $tenantId,
                    'views_delta' => $delta,
                    'updated_at' => $now,
                ]);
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

        foreach ($tenantsToFlush as $tId => $threadDeltas) {
            foreach ($threadDeltas as $tid => $rawDelta) {
                $delta = (int)$rawDelta;
                if ($delta <= 0) {
                    continue;
                }

                $applied = false;
                if ($this->threads !== null) {
                    $thread = $this->threads->find((int)$tid);
                    if ($thread instanceof Thread) {
                        $thread->views = max(0, $thread->views + $delta);
                        $this->threads->save($thread);
                        $applied = true;
                    }
                } elseif ($this->entityStore !== null) {
                    try {
                        $this->entityStore->increment(Thread::class, 'views', $delta, ['id' => (int)$tid]);
                        $applied = true;
                    } catch (Throwable $e) {
                        error_log($e->getMessage());
                    }
                }

                if ($applied) {
                    $flushedThreads++;
                }

                unset($this->buffer[$tId][$tid]);

                if ($this->entityStore !== null) {
                    try {
                        $delQb = $this->entityStore->query('thread_view_buffer');
                        if ($delQb instanceof QueryBuilder) {
                            $delQb
                                ->where('thread_id', (int)$tid)
                                ->where('tenant_id', (string)$tId)
                                ->delete();
                        }
                    } catch (Throwable $e) {
                        error_log($e->getMessage());
                    }
                }
            }
        }

        return $flushedThreads;
    }
}
