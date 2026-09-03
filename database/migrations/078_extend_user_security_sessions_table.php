<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'user_security_sessions', 'device_name', 'VARCHAR(100) NULL');
        $this->addColumn($pdo, 'user_security_sessions', 'location_city', 'VARCHAR(100) NULL');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'user_security_sessions', 'device_name');
        $this->dropColumn($pdo, 'user_security_sessions', 'location_city');
    }
};
