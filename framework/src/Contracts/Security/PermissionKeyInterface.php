<?php

declare(strict_types=1);

namespace Framework\Contracts\Security;

interface PermissionKeyInterface
{
    public function key(): string;
}
