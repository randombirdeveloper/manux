<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'notification_preferences', 'digest_frequency', "VARCHAR(10) NOT NULL DEFAULT 'none'");
        $this->addColumn($pdo, 'notification_preferences', 'quiet_hours_start', 'TINYINT NULL');
        $this->addColumn($pdo, 'notification_preferences', 'quiet_hours_end', 'TINYINT NULL');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'notification_preferences', 'digest_frequency');
        $this->dropColumn($pdo, 'notification_preferences', 'quiet_hours_start');
        $this->dropColumn($pdo, 'notification_preferences', 'quiet_hours_end');
    }
};
