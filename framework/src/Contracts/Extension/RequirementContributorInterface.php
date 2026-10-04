<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface RequirementContributorInterface
{
    public function checkRequirements(): array;
}
