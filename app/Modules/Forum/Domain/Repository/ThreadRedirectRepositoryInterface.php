<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

use App\Domain\Entities\ThreadRedirect;

interface ThreadRedirectRepositoryInterface
{
    public function save(ThreadRedirect $redirect): void;

    public function findBySource(int $sourceThreadId): ?ThreadRedirect;
}
