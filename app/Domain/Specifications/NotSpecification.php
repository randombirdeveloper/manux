<?php

declare(strict_types=1);

namespace App\Domain\Specifications;

final class NotSpecification extends AbstractSpecification
{
    public function __construct(private SpecificationInterface $spec)
    {
    }

    public function isSatisfiedBy(object $candidate): bool
    {
        return !$this->spec->isSatisfiedBy($candidate);
    }
}
