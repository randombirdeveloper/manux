<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface UniversalContributorInterface
{
    public function universal(): iterable;
}
