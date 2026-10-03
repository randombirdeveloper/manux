<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ThreadRedirect;
use App\Modules\Forum\Domain\Repository\ThreadRedirectRepositoryInterface;

final class EntityManagerThreadRedirectRepository implements ThreadRedirectRepositoryInterface
{
    public function __construct(
        private readonly ?EntityStoreInterface $em = null
    ) {
    }

    public function save(ThreadRedirect $redirect): void
    {
        $em = $this->em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $em?->save($redirect);
    }

    public function findBySource(int $sourceThreadId): ?ThreadRedirect
    {
        $em = $this->em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $res = $em?->findOneBy(ThreadRedirect::class, ['source_thread_id' => $sourceThreadId]);
        return $res instanceof ThreadRedirect ? $res : null;
    }
}
