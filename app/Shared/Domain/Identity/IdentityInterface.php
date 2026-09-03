<?php

declare(strict_types=1);

namespace App\Shared\Domain\Identity;

interface IdentityInterface
{
    public function getId(): int|string;
}
