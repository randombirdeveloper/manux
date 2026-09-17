<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface SlotContributorInterface
{
    public function slots(): iterable;
}
