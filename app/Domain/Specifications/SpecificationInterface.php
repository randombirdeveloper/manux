<?php

declare(strict_types=1);

namespace App\Domain\Specifications;

interface SpecificationInterface
{
    public function isSatisfiedBy(object $candidate): bool;
    public function and(SpecificationInterface $other): SpecificationInterface;
    public function or(SpecificationInterface $other): SpecificationInterface;
    public function not(): SpecificationInterface;
}

