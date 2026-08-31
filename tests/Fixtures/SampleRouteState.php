<?php

declare(strict_types=1);

namespace Tests\Fixtures;

enum SampleRouteState: string
{
    case Active = 'active';
    case Archived = 'archived';
}
