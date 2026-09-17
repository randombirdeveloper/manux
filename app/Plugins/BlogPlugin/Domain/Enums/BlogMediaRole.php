<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Enums;

enum BlogMediaRole: string
{
    case COVER = 'cover';
    case INLINE = 'inline';
    case ATTACHMENT = 'attachment';
}
