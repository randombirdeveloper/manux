<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface CommandContributorInterface
{
    public function commands(): array;
}
