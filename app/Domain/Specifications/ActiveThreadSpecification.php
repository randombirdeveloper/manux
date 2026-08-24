<?php

declare(strict_types=1);

namespace App\Domain\Specifications;

use App\Domain\Entities\Thread;

final class ActiveThreadSpecification extends AbstractSpecification
{
    public function isSatisfiedBy(object $candidate): bool
    {
        if (!$candidate instanceof Thread) {
            return false;
        }

        return !$candidate->getIsLocked() && $candidate->getDeletedAt() === null;
    }
}

