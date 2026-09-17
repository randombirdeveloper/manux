<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

enum ExtensionType: string
{
    case MODULE = 'module';
    case PLUGIN = 'plugin';
}
