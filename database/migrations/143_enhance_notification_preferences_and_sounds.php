<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'notification_preferences')) {
            if (!$this->hasColumn($pdo, 'notification_preferences', 'sound_enabled')) {
                $this->addColumn($pdo, 'notification_preferences', 'sound_enabled', 'INTEGER NOT NULL DEFAULT 0');
            }
            if (!$this->hasColumn($pdo, 'notification_preferences', 'sound_id')) {
                $this->addColumn($pdo, 'notification_preferences', 'sound_id', "VARCHAR(64) NOT NULL DEFAULT 'default'");
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'notification_preferences')) {
            if ($this->hasColumn($pdo, 'notification_preferences', 'sound_id')) {
                $this->dropColumn($pdo, 'notification_preferences', 'sound_id');
            }
            if ($this->hasColumn($pdo, 'notification_preferences', 'sound_enabled')) {
                $this->dropColumn($pdo, 'notification_preferences', 'sound_enabled');
            }
        }
    }
};
