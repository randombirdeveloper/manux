<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ExtensionConfigSchemaInterface
{
    public function getConfigSchema(): array;
}
