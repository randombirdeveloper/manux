<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'user_privacy_settings', 'profile_visibility', "VARCHAR(20) NOT NULL DEFAULT 'everyone'");
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'user_privacy_settings', 'profile_visibility');
    }
};
