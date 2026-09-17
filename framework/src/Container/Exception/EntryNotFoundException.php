<?php

declare(strict_types=1);

namespace Framework\Container\Exception;

use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;

final class EntryNotFoundException extends RuntimeException implements NotFoundExceptionInterface
{
}
