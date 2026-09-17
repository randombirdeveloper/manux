<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ExtensionSourceInterface
{
    public function discover(): iterable;

    public function getFingerprint(): string;
}
