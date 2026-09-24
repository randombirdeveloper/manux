<?php

declare(strict_types=1);

namespace App\Database\LiveMigration;

enum MigrationMode: string
{
    case IDLE = 'idle';
    case DUAL_WRITE = 'dual_write';
    case REPLICATION = 'replication';
    case VERIFICATION = 'verification';
    case CUTOVER = 'cutover';
    case ROLLBACK = 'rollback';

    public function allowsDualWrite(): bool
    {
        return in_array($this, [self::DUAL_WRITE, self::REPLICATION, self::VERIFICATION], true);
    }

    public function isCutover(): bool
    {
        return $this === self::CUTOVER;
    }

    public function isRollback(): bool
    {
        return $this === self::ROLLBACK;
    }
}
