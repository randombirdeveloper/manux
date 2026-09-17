<?php

declare(strict_types=1);

namespace App\Queue;

use RuntimeException;

class JobTimeoutException extends RuntimeException
{
}
