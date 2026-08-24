<?php

declare(strict_types=1);

namespace App\Events;

interface AsyncListenerInterface
{
    public function queue(object $event): void;
}

