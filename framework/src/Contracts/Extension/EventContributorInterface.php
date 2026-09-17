<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface EventContributorInterface
{
    public function listeners(): array;
}
