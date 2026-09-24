<?php

declare(strict_types=1);

namespace App\Database;

enum DatabaseDriver: string
{
    case MARIADB = 'mariadb';
    case SQLITE = 'sqlite';
}
