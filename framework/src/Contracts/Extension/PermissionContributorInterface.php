<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface PermissionContributorInterface
{
    public function permissions(): iterable;
}
