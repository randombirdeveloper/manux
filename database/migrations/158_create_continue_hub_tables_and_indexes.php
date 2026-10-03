<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'read_positions')) {
            if (!$this->hasColumn($pdo, 'read_positions', 'dwell_time_seconds')) {
                $this->addColumn($pdo, 'read_positions', 'dwell_time_seconds', 'integer default 0');
            }
            if (!$this->hasColumn($pdo, 'read_positions', 'viewport_percentage')) {
                $this->addColumn($pdo, 'read_positions', 'viewport_percentage', 'integer default 0');
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'read_positions')) {
            if ($this->hasColumn($pdo, 'read_positions', 'dwell_time_seconds')) {
                $this->dropColumn($pdo, 'read_positions', 'dwell_time_seconds');
            }
            if ($this->hasColumn($pdo, 'read_positions', 'viewport_percentage')) {
                $this->dropColumn($pdo, 'read_positions', 'viewport_percentage');
            }
        }
    }
};
